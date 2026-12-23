<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, errorMessage } from '@/api/client'
import type { QuestionDetail, QuestionGroup } from '@/api/types'
import ChoiceList from '@/components/ChoiceList.vue'
import ExplanationBox from '@/components/ExplanationBox.vue'
import GroupBlock from '@/components/GroupBlock.vue'
import StemText from '@/components/StemText.vue'
import { useFilePreview } from '@/composables/useFilePreview'

const route = useRoute()
const router = useRouter()
const isNew = computed(() => route.params.id === 'new')

const form = reactive({
  code: '', part: 5, category: '', level: '' as number | '', passage: '', transcript: '', stem: '', answer: 'A',
  translation: '', explanation: '', tip: '', vocabulary: '',
  choices: ['A', 'B', 'C', 'D'].map((label) => ({ label, text: '' })),
})
const audio = useFilePreview()
const image = useFilePreview()
/** File đang lưu trên máy chủ và nhóm dùng chung (nếu có) */
const saved = ref<{ audio_url: string | null; image_url: string | null }>({ audio_url: null, image_url: null })
const group = ref<QuestionGroup | null>(null)
const groupId = ref<number | null>(null)
const showPreview = ref(false)

const choices = computed(() => (form.part === 2 ? form.choices.slice(0, 3) : form.choices)) // Part 2 chỉ có A-C
/** Câu hỏi đúng như học viên thấy sau khi nộp, dựng từ nội dung đang gõ (chưa cần lưu) */
const preview = computed(() => ({
  ...form,
  audio_url: audio.url.value ?? saved.value.audio_url,
  image_url: image.url.value ?? saved.value.image_url,
}) as unknown as QuestionDetail)
const error = ref('')
const saving = ref(false)

onMounted(async () => {
  if (isNew.value) return
  const q = (await api.get(`/admin/questions/${route.params.id}`)).data.data
  saved.value = { audio_url: q.audio_url, image_url: q.image_url }
  group.value = q.group
  groupId.value = q.group_id
  // chỉ lấy các trường có trong form (bỏ id, group, audio_url...)
  Object.assign(form, {
    ...Object.fromEntries(Object.keys(form).map((k) => [k, q[k] ?? ''])),
    choices: ['A', 'B', 'C', 'D'].map((label) => ({ label, text: q.choices.find((c: { label: string }) => c.label === label)?.text ?? '' })),
  })
})

async function save() {
  saving.value = true
  error.value = ''
  // Có file nên phải gửi dạng multipart/form-data thay vì JSON
  const data = new FormData()
  for (const [k, v] of Object.entries(form)) {
    if (k === 'choices') continue
    data.append(k, String(v ?? '')) // gửi cả ô rỗng để xóa được nội dung cũ
  }
  choices.value.forEach((c, i) => {
    data.append(`choices[${i}][label]`, c.label)
    if (c.text) data.append(`choices[${i}][text]`, c.text)
  })
  if (audio.file.value) data.append('audio', audio.file.value)
  if (image.file.value) data.append('image', image.file.value)

  try {
    if (isNew.value) await api.post('/admin/questions', data)
    else {
      data.append('_method', 'PUT') // PHP chỉ đọc file từ request POST
      await api.post(`/admin/questions/${route.params.id}`, data)
    }
    router.push('/admin/cau-hoi')
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <h1 class="mb-4 text-4xl font-extrabold tracking-tight">{{ isNew ? 'Thêm câu hỏi' : 'Sửa câu hỏi' }}</h1>
    
    <form class="panel space-y-4 p-6" @submit.prevent="save">
      <p v-if="error" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ error }}</p>
      <div class="grid gap-4 sm:grid-cols-4">
        <div><label class="label">Mã</label><input v-model="form.code" class="field" /></div>
        <div><label class="label">Part</label><select v-model.number="form.part" class="field"><option v-for="p in 7" :key="p" :value="p">{{ p }}</option></select></div>
        <div><label class="label">Dạng câu</label><input v-model="form.category" class="field" /></div>
        <div><label class="label">Mục tiêu điểm</label><input v-model.number="form.level" class="field" type="number" /></div>
      </div>
      <div v-if="groupId" class="rounded-2xl border border-border bg-app p-4 text-sm">
        Câu này dùng chung đoạn văn / audio với các câu cùng nhóm.
        <RouterLink :to="`/admin/nhom/${groupId}`" class="font-semibold text-brand-700">Sửa phần dùng chung →</RouterLink>
      </div>
      <div v-else><label class="label">Đoạn văn / transcript (Part 3, 4, 6, 7)</label><textarea v-model="form.passage" class="field" rows="3" /></div>
      <div v-if="form.part <= 2"><label class="label">Lời thoại / transcript (chỉ hiện khi xem lại bài)</label><textarea v-model="form.transcript" class="field" rows="3" /></div>
      <div><label class="label">Câu hỏi (dùng ____ cho chỗ trống)</label><textarea v-model="form.stem" class="field" rows="2" /></div>
      <div class="grid gap-3 sm:grid-cols-2">
        <div v-for="c in choices" :key="c.label" class="flex items-center gap-2">
          <label class="flex items-center gap-1 font-bold"><input v-model="form.answer" type="radio" :value="c.label" /> {{ c.label }}</label>
          <input v-model="c.text" class="field" :placeholder="`Lựa chọn ${c.label}`" />
        </div>
      </div>
      <p class="text-xs text-fg2">Chọn nút tròn để đánh dấu đáp án đúng.</p>
      <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">File nghe (mp3)</label><input type="file" accept="audio/*" @change="audio.pick" /></div>
        <div><label class="label">Ảnh</label><input type="file" accept="image/*" @change="image.pick" /></div>
      </div>
      <div><label class="label">Dịch nghĩa</label><textarea v-model="form.translation" class="field" rows="2" /></div>
      <div><label class="label">Phân tích</label><textarea v-model="form.explanation" class="field" rows="3" /></div>
      <div><label class="label">Mẹo</label><textarea v-model="form.tip" class="field" rows="2" /></div>
      <div><label class="label">Từ vựng</label><textarea v-model="form.vocabulary" class="field" rows="2" /></div>
      <div class="flex justify-end gap-3">
        <button type="button" class="btn-ghost mr-auto" :aria-expanded="showPreview" @click="showPreview = !showPreview">{{ showPreview ? 'Ẩn xem trước' : 'Xem trước' }}</button>
        <RouterLink to="/admin/cau-hoi" class="btn-ghost">Hủy</RouterLink>
        <button class="btn-teal" :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu' }}</button>
      </div>
    </form>

    <div v-if="showPreview" class="mt-6 space-y-4">
      <p class="eyebrow">Học viên thấy sau khi nộp bài</p>
      <GroupBlock v-if="group" :group="group" />
      <p v-if="preview.passage" class="panel p-5 whitespace-pre-line">{{ preview.passage }}</p>
      <audio v-if="preview.audio_url" :key="preview.audio_url" :src="preview.audio_url" controls class="w-full" />
      <img v-if="preview.image_url" :src="preview.image_url" alt="" class="max-h-96 rounded-2xl border border-border" />
      <StemText :text="preview.stem" />
      <ChoiceList :choices="choices.map((c) => ({ label: c.label, text: c.text || null })) as QuestionDetail['choices']" :answer="preview.answer" />
      <ExplanationBox :question="{ ...preview, choices: choices as QuestionDetail['choices'] }" />
    </div>
  </div>
</template>
