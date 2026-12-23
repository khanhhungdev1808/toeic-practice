<script setup lang="ts">
import ReportButton from '@/components/ReportButton.vue'
import { onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Paginated, QuestionDetail } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import PracticeTabs from '@/components/PracticeTabs.vue'
import { catLabel } from '@/lib/categories'

const categories = ref<{ category: string; total: number }[]>([])
const category = ref('')
const search = ref('')
const page = ref(1)
const result = ref<Paginated<QuestionDetail> | null>(null)
const picked = ref<Record<number, string>>({}) // câu nào đã chọn đáp án thì hiện lời giải

/** Lớp màu cho lựa chọn (dùng chung kiểu thẻ câu hỏi của Sổ tay, Qjk8aq_*) */
function choiceClass(q: QuestionDetail, label: string) {
  const p = picked.value[q.id]
  if (!p) return ''
  if (label === q.answer) return 'Qjk8aq_choiceCorrect'
  return label === p ? 'Qjk8aq_choiceWrong' : ''
}

const { loading, error, run } = useAsync(async () => {
  const { data } = await api.get('/questions', {
    params: { part: 5, category: category.value || undefined, search: search.value || undefined, page: page.value, per_page: 10 },
  })
  result.value = data
})

onMounted(async () => {
  // chỉ lấy dạng câu của Part 5
  categories.value = (await api.get('/questions/categories')).data.data.filter((c: { part: number }) => c.part === 5)
  run()
})
watch([category], () => { page.value = 1; run() })
watch(page, run)

let debounce: number | undefined
watch(search, () => {
  window.clearTimeout(debounce)
  debounce = window.setTimeout(() => { page.value = 1; run() }, 400) // chờ người dùng gõ xong
})
</script>

<template>
  <PracticeTabs />
  <div class="Qjk8aq_container">
    <header style="margin-bottom: 14px">
      <h1 style="margin: 0; font-size: 1.6rem; font-weight: 800">Ngân hàng câu Part 5</h1>
      <p class="Qjk8aq_mutedNote" style="margin: 4px 0 0">Chọn đáp án để xem lời giải tiếng Việt ngay.</p>
    </header>

    <div class="Qjk8aq_filterPanel">
      <div class="Qjk8aq_filterRow">
        <select v-model="category" aria-label="Lọc theo dạng câu" class="Qjk8aq_filterSelect">
          <option value="">Mọi dạng câu</option>
          <option v-for="c in categories" :key="c.category" :value="c.category">{{ catLabel(c.category) }} ({{ c.total }})</option>
        </select>
        <input v-model="search" class="Qjk8aq_filterSelect" type="search" placeholder="Tìm theo nội dung câu hỏi…" aria-label="Tìm câu hỏi" />
      </div>
      <div v-if="result" class="Qjk8aq_resultBar"><span class="Qjk8aq_resultCount">{{ result.meta.total }} câu</span></div>
    </div>

    <LoadingState :loading="loading && !result" :error="error">
      <div v-if="result" class="Qjk8aq_questionList" :style="{ opacity: loading ? 0.6 : 1 }">
        <p v-if="!result.data.length" class="Qjk8aq_mutedNote">Không tìm thấy câu nào.</p>
        <article v-for="q in result.data" :key="q.id" class="Qjk8aq_qCard">
          <header class="Qjk8aq_qHead">
            <div class="Qjk8aq_qHeadLeft">
              <span class="Qjk8aq_partBadge">P5</span>
              <div>
                <div class="Qjk8aq_qTitle">{{ q.code }}</div>
                <div class="Qjk8aq_qSource">{{ q.level ? `Mức ${q.level}+` : 'Part 5' }}</div>
              </div>
            </div>
            <div class="Qjk8aq_qStatus">
              <span v-if="picked[q.id]" :class="picked[q.id] === q.answer ? 'Qjk8aq_masteredChip' : 'Qjk8aq_wrongChip'">{{ picked[q.id] === q.answer ? 'Đúng' : 'Chưa đúng' }}</span>
            </div>
          </header>
          <div v-if="q.category" class="Qjk8aq_tagsRow"><span class="Qjk8aq_subCategoryBadge">{{ catLabel(q.category) }}</span></div>
          <p v-if="q.stem" class="Qjk8aq_qText"><span>{{ q.stem }}</span></p>
          <ul class="Qjk8aq_choiceList">
            <li v-for="c in q.choices" :key="c.label" class="Qjk8aq_choice" :class="choiceClass(q, c.label)" :style="{ cursor: picked[q.id] ? 'default' : 'pointer' }" @click="!picked[q.id] && (picked[q.id] = c.label)">
              <span class="Qjk8aq_choiceKey">{{ c.label }}</span><span>{{ c.text }}</span>
            </li>
          </ul>
          <div v-if="picked[q.id] && (q.translation || q.explanation || q.tip)" class="Qjk8aq_explanation">
            <p v-if="q.translation" style="white-space: pre-line"><b>Dịch:</b> {{ q.translation }}</p>
            <p v-if="q.explanation" style="white-space: pre-line"><b>Phân tích:</b> {{ q.explanation }}</p>
            <p v-if="q.tip" style="white-space: pre-line"><b>Mẹo:</b> {{ q.tip }}</p>
          </div>
          <ReportButton v-if="picked[q.id]" :question-id="q.id" />
        </article>

        <div v-if="result.meta.last_page > 1" class="Qjk8aq_resultBar" style="justify-content: center; gap: 12px">
          <button type="button" class="Qjk8aq_primaryBtnSm" :disabled="page === 1" @click="page--">← Trước</button>
          <span class="Qjk8aq_resultCount">Trang {{ result.meta.current_page }}/{{ result.meta.last_page }}</span>
          <button type="button" class="Qjk8aq_primaryBtnSm" :disabled="page === result.meta.last_page" @click="page++">Sau →</button>
        </div>
      </div>
    </LoadingState>
  </div>
</template>
