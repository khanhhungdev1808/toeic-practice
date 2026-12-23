<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { api, errorMessage } from '@/api/client'
import type { Test } from '@/api/types'
import QuestionPicker, { type QuestionSummary } from './QuestionPicker.vue'

/** Danh sách đề + form tạo/sửa đề */
const tests = ref<Test[]>([])
const editing = ref<number | 'new' | null>(null)
const form = reactive({ slug: '', title: '', description: '', duration_minutes: 15, is_published: true })
const questions = ref<QuestionSummary[]>([])
/** Danh sách câu lúc mở đề và số lượt đã làm, để cảnh báo khi đổi câu của đề đã có người thi */
const original = ref('')
const attempts = ref(0)
const error = ref('')

async function load() {
  tests.value = (await api.get('/admin/tests')).data.data
}
onMounted(load)

async function edit(t?: Test) {
  error.value = ''
  if (!t) {
    Object.assign(form, { slug: '', title: '', description: '', duration_minutes: 15, is_published: true })
    questions.value = []
    attempts.value = 0
    editing.value = 'new'
    return
  }
  const { data } = (await api.get(`/admin/tests/${t.id}`)).data
  Object.assign(form, { slug: data.slug, title: data.title, description: data.description ?? '', duration_minutes: data.duration_minutes, is_published: data.is_published })
  questions.value = data.questions
  original.value = data.question_ids.join()
  attempts.value = data.attempts_count
  editing.value = t.id
}

async function save() {
  const ids = questions.value.map((q) => q.id)
  if (attempts.value && ids.join() !== original.value && !confirm(`Đề này đã có ${attempts.value} lượt làm. Đổi câu sẽ ảnh hưởng việc xem lại các bài đó. Vẫn lưu?`)) return
  const payload = { ...form, question_ids: ids }
  try {
    if (editing.value === 'new') await api.post('/admin/tests', payload)
    else await api.put(`/admin/tests/${editing.value}`, payload)
    editing.value = null
    load()
  } catch (e) {
    error.value = errorMessage(e)
  }
}

async function remove(t: Test) {
  if (!confirm(`Xóa đề "${t.title}"? Lịch sử làm đề này cũng bị xóa.`)) return
  await api.delete(`/admin/tests/${t.id}`)
  load()
}
</script>

<template>
  <div class="">
    <h1 class="text-4xl font-extrabold tracking-tight">Đề thi</h1>
    <p class="mt-1 mb-6 text-sm text-fg2">Tạo đề, sắp câu và ẩn/hiện đề</p>
    <div class="mb-4 flex justify-end"><button class="btn-teal" @click="edit()">+ Thêm đề</button></div>

    <form v-if="editing" class="panel mb-6 space-y-4 p-6" @submit.prevent="save">
      <p class="font-semibold">{{ editing === 'new' ? 'Đề mới' : 'Sửa đề' }}</p>
      <p v-if="error" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ error }}</p>
      <div class="grid gap-4 sm:grid-cols-3">
        <div><label class="label">Slug (đường dẫn)</label><input v-model="form.slug" class="field" required /></div>
        <div class="sm:col-span-2"><label class="label">Tiêu đề</label><input v-model="form.title" class="field" required /></div>
      </div>
      <div><label class="label">Mô tả</label><textarea v-model="form.description" class="field" rows="2" /></div>
      <div class="grid gap-4 sm:grid-cols-3">
        <div><label class="label">Thời gian (phút)</label><input v-model.number="form.duration_minutes" class="field" type="number" min="1" /></div>
        <label class="flex items-center gap-2 pt-6"><input v-model="form.is_published" type="checkbox" /> Công khai</label>
      </div>
      <QuestionPicker v-model="questions" />
      <p v-if="error" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ error }}</p>
      <div class="flex justify-end gap-3"><button type="button" class="btn-ghost" @click="editing = null">Hủy</button><button class="btn-teal">Lưu</button></div>
    </form>

    <div class="panel divide-y divide-line">
      <div v-for="t in tests" :key="t.id" class="flex items-center gap-4 px-5 py-3">
        <div class="flex-1">
          <p class="font-semibold">{{ t.title }} <span v-if="!t.is_published" class="tag-teal !bg-amber-100 !text-amber-700">Ẩn</span></p>
          <p class="text-sm text-fg2">/{{ t.slug }} · {{ t.questions_count }} câu · {{ t.duration_minutes }} phút</p>
        </div>
        <button class="font-semibold text-brand-700" @click="edit(t)">Sửa</button>
        <button class="text-rose-600" @click="remove(t)">Xóa</button>
      </div>
    </div>
  </div>
</template>
