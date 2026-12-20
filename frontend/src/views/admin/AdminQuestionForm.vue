<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, errorMessage } from '@/api/client'
import AdminNav from './AdminNav.vue'

const route = useRoute()
const router = useRouter()
const isNew = computed(() => route.params.id === 'new')

const form = reactive({
  code: '', part: 5, category: '', level: '' as number | '', passage: '', transcript: '', stem: '', answer: 'A',
  translation: '', explanation: '', tip: '', vocabulary: '',
  choices: ['A', 'B', 'C', 'D'].map((label) => ({ label, text: '' })),
})
const audio = ref<File | null>(null)
const image = ref<File | null>(null)
const error = ref('')
const saving = ref(false)

onMounted(async () => {
  if (isNew.value) return
  const q = (await api.get(`/admin/questions/${route.params.id}`)).data.data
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
    if (v !== '' && v !== null) data.append(k, String(v))
  }
  const choices = form.part === 2 ? form.choices.slice(0, 3) : form.choices // Part 2 chỉ có A-C
  choices.forEach((c, i) => {
    data.append(`choices[${i}][label]`, c.label)
    if (c.text) data.append(`choices[${i}][text]`, c.text)
  })
  if (audio.value) data.append('audio', audio.value)
  if (image.value) data.append('image', image.value)

  try {
    if (isNew.value) await api.post('/admin/questions', data)
    else {
      data.append('_method', 'PUT') // PHP chỉ đọc file từ request POST
      await api.post(`/admin/questions/${route.params.id}`, data)
    }
    router.push('/admin')
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="container-page max-w-3xl py-10">
    <h1 class="mb-4 text-3xl font-extrabold">{{ isNew ? 'Thêm câu hỏi' : 'Sửa câu hỏi' }}</h1>
    <AdminNav />
    <form class="card space-y-4 p-6" @submit.prevent="save">
      <p v-if="error" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ error }}</p>
      <div class="grid gap-4 sm:grid-cols-4">
        <div><label class="label">Mã</label><input v-model="form.code" class="input" /></div>
        <div><label class="label">Part</label><select v-model.number="form.part" class="input"><option v-for="p in 7" :key="p" :value="p">{{ p }}</option></select></div>
        <div><label class="label">Dạng câu</label><input v-model="form.category" class="input" /></div>
        <div><label class="label">Mục tiêu điểm</label><input v-model.number="form.level" class="input" type="number" /></div>
      </div>
      <div><label class="label">Đoạn văn / transcript (Part 3, 4, 6, 7)</label><textarea v-model="form.passage" class="input" rows="3" /></div>
      <div v-if="form.part <= 2"><label class="label">Lời thoại / transcript (chỉ hiện khi xem lại bài)</label><textarea v-model="form.transcript" class="input" rows="3" /></div>
      <div><label class="label">Câu hỏi (dùng ____ cho chỗ trống)</label><textarea v-model="form.stem" class="input" rows="2" /></div>
      <div class="grid gap-3 sm:grid-cols-2">
        <div v-for="c in (form.part === 2 ? form.choices.slice(0, 3) : form.choices)" :key="c.label" class="flex items-center gap-2">
          <label class="flex items-center gap-1 font-bold"><input v-model="form.answer" type="radio" :value="c.label" /> {{ c.label }}</label>
          <input v-model="c.text" class="input" :placeholder="`Lựa chọn ${c.label}`" />
        </div>
      </div>
      <p class="text-xs text-muted">Chọn nút tròn để đánh dấu đáp án đúng.</p>
      <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">File nghe (mp3)</label><input type="file" accept="audio/*" @change="audio = ($event.target as HTMLInputElement).files?.[0] ?? null" /></div>
        <div><label class="label">Ảnh</label><input type="file" accept="image/*" @change="image = ($event.target as HTMLInputElement).files?.[0] ?? null" /></div>
      </div>
      <div><label class="label">Dịch nghĩa</label><textarea v-model="form.translation" class="input" rows="2" /></div>
      <div><label class="label">Phân tích</label><textarea v-model="form.explanation" class="input" rows="3" /></div>
      <div><label class="label">Mẹo</label><textarea v-model="form.tip" class="input" rows="2" /></div>
      <div><label class="label">Từ vựng</label><textarea v-model="form.vocabulary" class="input" rows="2" /></div>
      <div class="flex justify-end gap-3">
        <RouterLink to="/admin" class="btn-outline">Hủy</RouterLink>
        <button class="btn-primary" :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu' }}</button>
      </div>
    </form>
  </div>
</template>
