<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { api, errorMessage } from '@/api/client'

/**
 * Chọn và sắp câu cho đề. Câu cùng nhóm (chung đoạn văn / audio) luôn đi thành một khối:
 * thêm, bỏ, đổi chỗ đều theo khối để đề không bị xé đôi.
 */
export interface QuestionSummary { id: number; code: string | null; part: number; group_id: number | null; stem: string; issues: string[] }

const selected = defineModel<QuestionSummary[]>({ required: true })

const blocks = computed(() => {
  const out: QuestionSummary[][] = []
  for (const q of selected.value) {
    const last = out[out.length - 1]
    if (q.group_id && last?.[0]?.group_id === q.group_id) last.push(q)
    else out.push([q])
  }
  return out
})
const commit = (next: QuestionSummary[][]) => (selected.value = next.flat())

function move(from: number, to: number) {
  if (to < 0 || to >= blocks.value.length || from === to) return
  const next = [...blocks.value]
  next.splice(to, 0, ...next.splice(from, 1))
  commit(next)
}
const remove = (i: number) => commit(blocks.value.filter((_, n) => n !== i))
const dragging = ref<number | null>(null)
function drop(i: number) {
  if (dragging.value !== null) move(dragging.value, i)
  dragging.value = null
}

const chosen = computed(() => new Set(selected.value.map((q) => q.id)))
/** Số thứ tự trong đề của câu đầu mỗi khối */
const starts = computed(() => blocks.value.map((_, i) => blocks.value.slice(0, i).reduce((n, b) => n + b.length, 1)))
const partCounts = computed(() => {
  const counts: Record<number, number> = {}
  for (const q of selected.value) counts[q.part] = (counts[q.part] ?? 0) + 1
  return Object.entries(counts)
})
const flawed = computed(() => selected.value.filter((q) => q.issues.length).length)

/* ---------- Tìm trong ngân hàng câu hỏi ---------- */
const search = ref('')
const part = ref('')
const found = ref<QuestionSummary[][]>([])
const loadError = ref('')
let latest = 0
async function find() {
  const request = ++latest
  loadError.value = ''
  try {
    const { data } = await api.get('/admin/question-bank', { params: { search: search.value || undefined, part: part.value || undefined } })
    if (request === latest) found.value = data.data // bỏ kết quả cũ về muộn
  } catch (e) {
    loadError.value = errorMessage(e)
  }
}
onMounted(find)
watch(part, find)
let timer: number | undefined
watch(search, () => {
  clearTimeout(timer)
  timer = window.setTimeout(find, 300)
})

const missing = (block: QuestionSummary[]) => block.filter((q) => !chosen.value.has(q.id))
const add = (block: QuestionSummary[]) => (selected.value = [...selected.value, ...missing(block)])
</script>

<template>
  <div class="grid gap-4 xl:grid-cols-2">
    <section>
      <p class="label">Câu trong đề ({{ selected.length }})</p>
      <p v-if="selected.length" class="mb-2 text-xs text-fg2">
        <span v-for="[p, n] in partCounts" :key="p" class="mr-3">Part {{ p }}: {{ n }}</span>
        <span v-if="flawed" class="font-semibold text-rose-600">{{ flawed }} câu còn thiếu dữ liệu</span>
      </p>
      <div class="max-h-[28rem] space-y-2 overflow-y-auto pr-1">
        <p v-if="!selected.length" class="text-sm text-fg2">Chưa có câu nào. Tìm ở khung bên cạnh rồi bấm Thêm.</p>
        <div
          v-for="(block, i) in blocks" :key="block[0]!.id" draggable="true"
          class="flex cursor-grab items-start gap-2 rounded-2xl border border-border bg-surface p-3 text-sm"
          @dragstart="dragging = i" @dragend="dragging = null" @dragover.prevent @drop.prevent="drop(i)"
        >
          <ul class="min-w-0 flex-1 space-y-1">
            <li v-for="(q, n) in block" :key="q.id">
              <p class="truncate"><b>{{ starts[i]! + n }}.</b> {{ q.stem || 'Câu nghe (không có chữ)' }}</p>
              <p class="text-xs text-fg2">Part {{ q.part }} · {{ q.code ?? q.id }} <span v-if="q.issues.length" class="text-rose-600">· {{ q.issues.join(', ') }}</span></p>
            </li>
          </ul>
          <button type="button" aria-label="Chuyển lên" :disabled="i === 0" class="disabled:opacity-30" @click="move(i, i - 1)">↑</button>
          <button type="button" aria-label="Chuyển xuống" :disabled="i === blocks.length - 1" class="disabled:opacity-30" @click="move(i, i + 1)">↓</button>
          <button type="button" aria-label="Bỏ khỏi đề" class="text-rose-600" @click="remove(i)">✕</button>
        </div>
      </div>
    </section>

    <section>
      <p class="label">Ngân hàng câu hỏi</p>
      <div class="mb-2 flex gap-2">
        <input v-model="search" class="field" placeholder="Tìm nội dung hoặc mã câu…" @keydown.enter.prevent="find" />
        <select v-model="part" class="field max-w-32" aria-label="Lọc theo Part">
          <option value="">Mọi Part</option>
          <option v-for="p in 7" :key="p" :value="p">Part {{ p }}</option>
        </select>
      </div>
      <p v-if="loadError" class="text-sm text-rose-600">{{ loadError }}</p>
      <div class="max-h-[25rem] space-y-2 overflow-y-auto pr-1">
        <p v-if="!found.length && !loadError" class="text-sm text-fg2">Không tìm thấy câu nào.</p>
        <div v-for="block in found" :key="block[0]!.id" class="flex items-start gap-2 rounded-2xl border border-border p-3 text-sm">
          <div class="min-w-0 flex-1">
            <p class="truncate">{{ block[0]!.stem || 'Câu nghe (không có chữ)' }}</p>
            <p class="text-xs text-fg2">Part {{ block[0]!.part }} · {{ block[0]!.code ?? block[0]!.id }}<span v-if="block.length > 1"> · nhóm {{ block.length }} câu</span></p>
          </div>
          <button type="button" class="shrink-0 font-semibold text-brand-700 disabled:text-fg2" :disabled="!missing(block).length" @click="add(block)">{{ missing(block).length ? 'Thêm' : 'Đã có' }}</button>
        </div>
      </div>
      <p class="mt-2 text-xs text-fg2">Chỉ hiện 15 kết quả đầu, gõ thêm chữ hoặc chọn Part để thu hẹp.</p>
    </section>
  </div>
</template>
