<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { api, errorMessage } from '@/api/client'
import type { Paginated, Topic } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'

/** Quản lý chủ đề và từ vựng, kèm nhập hàng loạt từ CSV */
interface AdminWord { id: number; topic_id: number; word: string; meaning: string; ipa: string | null; pos: string | null; band: number | null; example: string | null }

const topics = ref<Topic[]>([])
const topicId = ref<number | ''>('')
const topic = computed(() => topics.value.find((t) => t.id === topicId.value))
const search = ref('')
const page = ref(1)
const words = ref<Paginated<AdminWord> | null>(null)
const message = ref('')
const failure = ref('')

const loadTopics = async () => (topics.value = (await api.get('/topics')).data.data)
const { loading, error, run } = useAsync(async () => {
  words.value = (await api.get('/admin/words', { params: { topic_id: topicId.value || undefined, search: search.value || undefined, page: page.value } })).data
})
onMounted(() => Promise.all([loadTopics().catch((e) => (failure.value = errorMessage(e))), run()]))
watch(page, run)
const find = () => (page.value === 1 ? run() : (page.value = 1))
watch(topicId, () => {
  editing.value = null
  find()
})

/** Chạy một thao tác rồi tải lại danh sách; lỗi hiện ở đầu trang */
async function act(action: () => Promise<unknown>) {
  message.value = failure.value = ''
  try {
    await action()
    await Promise.all([loadTopics(), run()])
    return true
  } catch (e) {
    failure.value = errorMessage(e)
    return false
  }
}

/* ---------- Chủ đề ---------- */
function addTopic() {
  const name = prompt('Tên chủ đề mới:')?.trim()
  if (name) act(async () => (topicId.value = (await api.post('/admin/topics', { name })).data.data.id))
}
function renameTopic() {
  const t = topic.value!
  const name = prompt('Tên mới:', t.name)?.trim()
  if (name) act(() => api.put(`/admin/topics/${t.id}`, { name, name_en: t.name_en }))
}
async function removeTopic() {
  const t = topic.value!
  if (!confirm(`Xóa chủ đề "${t.name}" cùng ${t.words_count} từ? Tiến độ học các từ này của người học cũng mất.`)) return
  if (await act(() => api.delete(`/admin/topics/${t.id}`))) topicId.value = ''
}
function importCsv(e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = '' // chọn lại đúng file đó vẫn chạy
  if (!file) return
  const data = new FormData()
  data.append('file', file)
  act(async () => {
    const r = (await api.post(`/admin/topics/${topicId.value}/import`, data)).data.data
    message.value = `Thêm ${r.created} từ, cập nhật ${r.updated} từ.` + (r.skipped.length ? ` Bỏ qua ${r.skipped.length} dòng lỗi: ${r.skipped.slice(0, 20).join(', ')}.` : '')
  })
}

/* ---------- Từ ---------- */
const editing = ref<number | 'new' | null>(null)
const blank = { topic_id: 0, word: '', meaning: '', ipa: '', pos: '', band: '' as number | '', example: '' }
const form = reactive({ ...blank })
function edit(w?: AdminWord) {
  Object.assign(form, blank, w ? Object.fromEntries(Object.entries(w).map(([k, v]) => [k, v ?? ''])) : { topic_id: topicId.value })
  editing.value = w?.id ?? 'new'
}
async function save() {
  const payload = { ...form, band: form.band || null }
  if (await act(() => (editing.value === 'new' ? api.post('/admin/words', payload) : api.put(`/admin/words/${editing.value}`, payload)))) editing.value = null
}
function remove(w: AdminWord) {
  if (confirm(`Xóa từ "${w.word}"?`)) act(() => api.delete(`/admin/words/${w.id}`))
}
</script>

<template>
  <div>
    <h1 class="text-4xl font-extrabold tracking-tight">Từ vựng</h1>
    <p class="mt-1 mb-6 text-sm text-fg2">Chủ đề, từ và nhập hàng loạt</p>

    <div class="mb-3 flex flex-wrap items-center gap-3">
      <select v-model="topicId" class="field !w-64" aria-label="Chủ đề">
        <option value="">Mọi chủ đề</option>
        <option v-for="t in topics" :key="t.id" :value="t.id">{{ t.name }} ({{ t.words_count }})</option>
      </select>
      <input v-model="search" class="field !w-64" placeholder="Tìm từ hoặc nghĩa…" @keyup.enter="find" />
      <button type="button" class="btn-ghost ml-auto" @click="addTopic">+ Chủ đề</button>
    </div>
    <div v-if="topic" class="mb-4 flex flex-wrap items-center gap-3 text-sm">
      <button type="button" class="btn-teal" @click="edit()">+ Thêm từ</button>
      <label class="btn-ghost cursor-pointer">Nhập CSV<input type="file" accept=".csv,.txt" class="sr-only" @change="importCsv" /></label>
      <button type="button" class="font-semibold text-brand-700" @click="renameTopic">Đổi tên chủ đề</button>
      <button type="button" class="text-rose-600" @click="removeTopic">Xóa chủ đề</button>
      <span class="w-full text-xs text-fg2">CSV: dòng đầu ghi word,meaning (có thể thêm ipa,pos,band,example). Từ đã có trong chủ đề sẽ được cập nhật.</span>
    </div>

    <p v-if="message" role="status" class="mb-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ message }}</p>
    <p v-if="failure" class="mb-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ failure }}</p>

    <form v-if="editing" class="panel mb-4 grid gap-3 p-5 sm:grid-cols-2" @submit.prevent="save">
      <div><label class="label">Từ</label><input v-model="form.word" class="field" required /></div>
      <div><label class="label">Nghĩa</label><input v-model="form.meaning" class="field" required /></div>
      <div><label class="label">Phiên âm</label><input v-model="form.ipa" class="field" /></div>
      <div><label class="label">Từ loại</label><input v-model="form.pos" class="field" /></div>
      <div><label class="label">Mức điểm</label><input v-model.number="form.band" class="field" type="number" min="10" max="990" /></div>
      <div><label class="label">Ví dụ</label><input v-model="form.example" class="field" /></div>
      <div class="flex justify-end gap-3 sm:col-span-2"><button type="button" class="btn-ghost" @click="editing = null">Hủy</button><button class="btn-teal">Lưu</button></div>
    </form>

    <LoadingState :loading="loading && !words" :error="error">
      <div v-if="words" class="panel overflow-x-auto">
        <table class="w-full text-left text-sm">
          <tbody class="divide-y divide-line">
            <tr v-for="w in words.data" :key="w.id">
              <td class="px-4 py-3 font-semibold">{{ w.word }} <span class="font-normal text-fg2">{{ w.ipa }}</span></td>
              <td class="px-4 py-3">{{ w.meaning }}</td>
              <td class="px-4 py-3 text-fg2">{{ w.band }}</td>
              <td class="space-x-3 px-4 py-3 text-right whitespace-nowrap">
                <button type="button" class="font-semibold text-brand-700" @click="edit(w)">Sửa</button>
                <button type="button" class="text-rose-600" @click="remove(w)">Xóa</button>
              </td>
            </tr>
          </tbody>
        </table>
        <p v-if="!words.data.length" class="p-5 text-sm text-fg2">Không có từ nào.</p>
        <div class="flex items-center justify-between border-t border-border px-4 py-3 text-sm">
          <span class="text-fg2">{{ words.meta.total }} từ</span>
          <div class="flex gap-2">
            <button class="btn-ghost !py-1" :disabled="page === 1" @click="page--">←</button>
            <span class="px-2 py-1">{{ page }}/{{ words.meta.last_page }}</span>
            <button class="btn-ghost !py-1" :disabled="page === words.meta.last_page" @click="page++">→</button>
          </div>
        </div>
      </div>
    </LoadingState>
  </div>
</template>
