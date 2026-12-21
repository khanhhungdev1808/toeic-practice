<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { api, errorMessage } from '@/api/client'
import type { TranslationCheck, WritingTranslation } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'

/**
 * "Luyện dịch câu công sở Việt – Anh" ở cuối trang Luyện viết (markup _6_OdbW_* của trang gốc).
 * Câu mẫu nằm ở server và chỉ trả về khi bấm Kiểm tra, giống quy tắc không lộ đáp án ở các phần khác.
 */
const props = defineProps<{ open?: boolean }>()
const expanded = ref(!!props.open)
watch(() => props.open, (v) => { if (v) expanded.value = true })

const LEVELS = [
  { id: 'A2', label: 'Cơ bản · A2' },
  { id: 'B1', label: 'Trung cấp · B1' },
  { id: 'B2', label: 'Nâng cao · B2' },
] as const

const all = ref<WritingTranslation[]>([])
const loadError = ref<string | null>(null)
// Chỉ tải khi mở khung lần đầu để trang danh sách đề không phải gọi thêm API
watch(expanded, async (v) => {
  if (!v || all.value.length) return
  try {
    all.value = (await api.get('/writing/translations')).data.data
  } catch (e) {
    loadError.value = errorMessage(e)
  }
}, { immediate: true })

const level = ref<'A2' | 'B1' | 'B2'>('A2')
const index = ref(0)
const answer = ref('')
const result = ref<TranslationCheck | null>(null)
const checking = ref(false)

const list = computed(() => all.value.filter((t) => t.level === level.value))
const current = computed(() => list.value.length ? list.value[index.value % list.value.length] : null)

// "Đã tập" lưu trên máy, không cần tài khoản
const DONE_KEY = 'writing-translate-done'
const done = ref<Record<string, true>>(JSON.parse(localStorage.getItem(DONE_KEY) ?? '{}'))
const doneCount = computed(() => list.value.filter((t) => done.value[t.slug]).length)

function pickLevel(id: 'A2' | 'B1' | 'B2') {
  level.value = id
  index.value = 0
  reset()
}
function reset() {
  answer.value = ''
  result.value = null
}
function next() {
  index.value = (index.value + 1) % Math.max(1, list.value.length)
  reset()
}
async function check() {
  if (!current.value || !answer.value.trim()) return
  checking.value = true
  try {
    result.value = (await api.post(`/writing/translations/${current.value.slug}/check`, { answer: answer.value })).data
    done.value = { ...done.value, [current.value.slug]: true }
    localStorage.setItem(DONE_KEY, JSON.stringify(done.value))
  } catch (e) {
    loadError.value = errorMessage(e)
  } finally {
    checking.value = false
  }
}
</script>

<template>
  <section id="group-translate" class="_6_OdbW_wrap" aria-label="Luyện viết dịch câu cơ bản">
    <button type="button" class="_6_OdbW_trigger" :aria-expanded="expanded" @click="expanded = !expanded">
      <span class="_6_OdbW_triggerIcon" aria-hidden="true"><TmIcon :d="I.pencil" :size="17" /></span>
      <span class="_6_OdbW_triggerText">
        <strong>Luyện dịch câu công sở Việt – Anh (A2 · B1 · B2)</strong>
        <small>{{ all.length || 18 }} câu ngắn khởi động trước khi viết Email/Essay — chấm đối chiếu tức thì, miễn phí</small>
      </span>
      <TmIcon :d="I.chevronDown" :size="17" :class="expanded ? '_6_OdbW_chevronOpen' : '_6_OdbW_chevron'" />
    </button>

    <div v-if="expanded" class="_6_OdbW_body">
      <p v-if="loadError" class="JWTDEa_alert">{{ loadError }}</p>
      <p v-else-if="!all.length" class="_6_OdbW_tipLine">Chưa có câu dịch. Thêm <code>translate.json</code> vào thư mục đề rồi chạy <code>toeic:import-writing</code>.</p>
      <template v-if="current">
        <div class="_6_OdbW_topRow">
          <div class="_6_OdbW_levels" role="group" aria-label="Chọn cấp độ dịch câu">
            <button v-for="l in LEVELS" :key="l.id" type="button" class="_6_OdbW_levelBtn" :aria-pressed="level === l.id" @click="pickLevel(l.id)">{{ l.label }}</button>
          </div>
          <span class="_6_OdbW_counter">Câu {{ (index % list.length) + 1 }}/{{ list.length }} · Đã tập {{ doneCount }}/{{ list.length }}</span>
        </div>

        <div class="_6_OdbW_promptBox">
          <span class="_6_OdbW_topicTag">{{ current.topic }}</span>
          <p class="_6_OdbW_viSentence">{{ current.vi }}</p>
          <div class="_6_OdbW_keywords">
            <span>Từ khóa gợi ý:</span>
            <code v-for="k in current.keywords" :key="k" class="_6_OdbW_kwChip">{{ k }}</code>
          </div>
        </div>

        <form class="_6_OdbW_form" @submit.prevent="check">
          <textarea v-model="answer" class="_6_OdbW_input" rows="2" placeholder="Viết câu tiếng Anh của bạn tại đây..." lang="en" @input="result = null" />
          <div class="_6_OdbW_actions">
            <button type="submit" class="_6_OdbW_checkBtn" :disabled="!answer.trim() || checking">Kiểm tra &amp; xem câu mẫu</button>
            <button type="button" class="_6_OdbW_nextBtn" @click="next">Câu tiếp theo <TmIcon :d="I.arrowRight" :size="14" /></button>
          </div>
        </form>

        <div v-if="result" class="_6_OdbW_feedback">
          <div class="_6_OdbW_fbHead">
            <span class="_6_OdbW_fbBadge"><TmIcon :d="I.checkCircle" :size="14" /> Từ khóa: {{ result.keyword_hits }}/{{ result.keyword_total }}</span>
            <span class="_6_OdbW_fbMatch">Độ khớp từ vựng: {{ result.similarity }}%</span>
          </div>
          <p class="_6_OdbW_modelLine" lang="en"><span>Câu chuẩn công sở:</span> {{ result.model_en }}</p>
          <p v-if="result.tip_vi" class="_6_OdbW_tipLine">{{ result.tip_vi }}</p>
        </div>
      </template>
    </div>
  </section>
</template>
