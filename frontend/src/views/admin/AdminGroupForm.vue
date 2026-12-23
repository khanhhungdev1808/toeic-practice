<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, errorMessage } from '@/api/client'
import GroupBlock from '@/components/GroupBlock.vue'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import { useFilePreview } from '@/composables/useFilePreview'

/** Sửa đoạn văn, lời thoại, audio, ảnh dùng chung của một nhóm câu (Part 3, 4, 6, 7) */
interface AdminGroup {
  id: number; part: number; passage: string | null; transcript: string | null; translation: string | null
  audio_url: string | null; image_url: string | null; questions: { id: number; code: string | null }[]
}

const route = useRoute()
const router = useRouter()
const group = ref<AdminGroup | null>(null)
const form = reactive({ passage: '', transcript: '', translation: '' })
const audio = useFilePreview()
const image = useFilePreview()
const saveError = ref('')
const saving = ref(false)

const { loading, error, run } = useAsync(async () => {
  group.value = (await api.get(`/admin/groups/${route.params.id}`)).data.data as AdminGroup
  Object.assign(form, { passage: group.value.passage ?? '', transcript: group.value.transcript ?? '', translation: group.value.translation ?? '' })
})
onMounted(run)

const preview = computed(() => ({
  id: group.value!.id,
  part: group.value!.part,
  passage: form.passage,
  transcript: form.transcript,
  translation: form.translation,
  audio_url: audio.url.value ?? group.value!.audio_url ?? undefined,
  image_url: image.url.value ?? group.value!.image_url ?? undefined,
}))

async function save() {
  saving.value = true
  saveError.value = ''
  const data = new FormData()
  data.append('_method', 'PUT') // PHP chỉ đọc file từ request POST
  for (const [k, v] of Object.entries(form)) data.append(k, v) // gửi cả ô rỗng để xóa được nội dung
  if (audio.file.value) data.append('audio', audio.file.value)
  if (image.file.value) data.append('image', image.file.value)
  try {
    await api.post(`/admin/groups/${route.params.id}`, data)
    router.back()
  } catch (e) {
    saveError.value = errorMessage(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <h1 class="text-4xl font-extrabold tracking-tight">Phần dùng chung</h1>
    <LoadingState :loading="loading && !group" :error="error">
      <template v-if="group">
        <p class="mt-1 mb-6 text-sm text-fg2">
          Part {{ group.part }} · dùng cho {{ group.questions.length }} câu:
          <RouterLink v-for="q in group.questions" :key="q.id" :to="`/admin/cau-hoi/${q.id}`" class="mr-2 font-semibold text-brand-700">{{ q.code ?? q.id }}</RouterLink>
        </p>
        <form class="panel space-y-4 p-6" @submit.prevent="save">
          <p v-if="saveError" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ saveError }}</p>
          <div><label class="label">Đoạn văn (nhiều đoạn ngăn bằng dòng ---)</label><textarea v-model="form.passage" class="field" rows="8" /></div>
          <div><label class="label">Lời thoại (chỉ hiện khi xem lại bài)</label><textarea v-model="form.transcript" class="field" rows="6" /></div>
          <div><label class="label">Bản dịch</label><textarea v-model="form.translation" class="field" rows="4" /></div>
          <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Thay file nghe</label><input type="file" accept="audio/*" @change="audio.pick" /></div>
            <div><label class="label">Thay ảnh</label><input type="file" accept="image/*" @change="image.pick" /></div>
          </div>
          <div class="flex justify-end gap-3">
            <button type="button" class="btn-ghost" @click="router.back()">Hủy</button>
            <button class="btn-teal" :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu' }}</button>
          </div>
        </form>
        <p class="eyebrow mt-8 mb-2">Xem trước</p>
        <GroupBlock :group="preview" />
      </template>
    </LoadingState>
  </div>
</template>
