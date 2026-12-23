<script setup lang="ts">
import ReportButton from '@/components/ReportButton.vue'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api/client'
import type { Question, QuestionGroup, Stats } from '@/api/types'
import BookmarkButton from '@/components/practice/BookmarkButton.vue'
import DictationPanel from '@/components/practice/DictationPanel.vue'
import ListenTranscript from '@/components/practice/ListenTranscript.vue'
import Part1Card from '@/components/practice/Part1Card.vue'
import Part2Card from '@/components/practice/Part2Card.vue'
import ReadingSet from '@/components/practice/ReadingSet.vue'
import ShadowPanel from '@/components/practice/ShadowPanel.vue'
import TmAudio from '@/components/tm/TmAudio.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useFocusMode } from '@/composables/useFocusMode'
import { catLabel } from '@/lib/categories'
import { markDone } from '@/lib/daily'
import { loadLines, practiceLines } from '@/lib/dialogue'
import { JOURNEY, partInfo } from '@/lib/places'
import { isGroupPart, type RunResult, STATUS_LABEL, topicStat, topicStatus } from '@/lib/practice'
import { addStamp } from '@/lib/stamps'
import { I } from '@/lib/tmIcons'
import { STRUCTURE_LABEL, structureOf } from '@/lib/reading'
import { parseDialogue, type TranscriptLine } from '@/lib/transcript'
import { useAuthStore } from '@/stores/auth'

/**
 * Màn làm bài luyện Part, dựng theo markup gốc:
 * - Giới thiệu (Dvqpqa_intro*, njkbDa_intro*): số câu, tiến độ chuyên đề, chọn chế độ Học kỹ / Tốc độ 20s.
 * - Part 1 (JxckKq_*, Part1Card) và Part 2 (fwTVeG_*, Part2Card): bố cục riêng có tab "Xem lời thoại".
 * - Part 5 (một câu mỗi màn, njkbDa_*): chọn là chấm ngay, hiện lời giải bên phải.
 * - Part 3, 4 (một "set" mỗi màn, cVP28G_*): chọn đủ các câu rồi "Nộp bài Set này".
 *   Có thêm công cụ nghe: Chép chính tả, Đọc nhại, Đọc trước 8s, Xem lời thoại (tab cVP28G_modeTabs).
 * - Part 6, 7 (một đoạn văn mỗi màn): màn đọc tách đôi ReadingSet (_7lfKXa_*, bUxhVG_*); Part 7 có lọc Đoạn đơn/đôi/ba.
 * - Kết quả (RvezwW_*, pxnReq_*, f7P2da_*).
 * Đáp án chỉ có sau khi gửi lên /practice/check, nên không lộ đáp án trước khi chọn.
 */
/** size: số câu cố định (trang /try "Phản xạ 5 câu" dùng lại màn này với 5 câu Part 5, vào thẳng bài) */
const props = defineProps<{ part: number; size?: number }>()
const route = useRoute()
const auth = useAuthStore()
const info = computed(() => partInfo(props.part))
const category = computed(() => (route.query.category as string) || null)
/** Luyện riêng 1 Part của 1 đề (từ nút P1–P7 ở Kho đề) */
const testSlug = computed(() => (route.query.test as string) || null)
const testTitle = ref<string | null>(null)
const grouped = computed(() => isGroupPart(props.part))

const questions = ref<Question[]>([])
const results = ref<Record<number, RunResult>>({})
/** Part 2: câu nào đã bấm phát audio (đáp án chỉ mở sau đó, kể cả khi chọn bằng phím) */
const heard = ref<Record<number, boolean>>({})
/** Tự phát audio khi chuyển câu (người dùng vừa bấm nên trình duyệt cho phát), câu đầu thì để người học tự bấm */
const autoplay = ref(false)
const picks = ref<Record<number, string>>({}) // lựa chọn tạm của Part nhóm, trước khi nộp set
const screen = ref(0)
const phase = ref<'loading' | 'intro' | 'run' | 'done'>('loading')
const mode = ref<'study' | 'speed'>('study')
const loadError = ref<string | null>(null)
const stats = ref<Stats | null>(null)
/** Danh sách id câu cần làm lại (nút "Làm lại câu sai"); rỗng = làm cả lượt */
const onlyIds = ref<number[] | null>(null)

async function load() {
  phase.value = 'loading'
  loadError.value = null
  try {
    const { data } = await api.get(`/practice/part/${props.part}`, {
      params: { category: category.value || undefined, size: props.size ?? (route.query.size || undefined), test: testSlug.value || undefined },
    })
    questions.value = data.data
    if (testSlug.value && !testTitle.value) testTitle.value = (await api.get(`/tests/${testSlug.value}`)).data.data.title
    reset()
    // "Thử 1 câu" vào thẳng bài, không cần màn giới thiệu
    phase.value = route.query.size || props.size ? 'run' : 'intro'
  } catch (e) {
    loadError.value = String(e)
  }
}
function reset() {
  results.value = {}
  picks.value = {}
  heard.value = {}
  autoplay.value = false
  screen.value = 0
  onlyIds.value = null
  detailOpen.value = {}
  tool.value = 'do'
}
onMounted(async () => {
  load()
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
})
watch(() => route.fullPath, () => route.name === 'part-practice' && load())

/* ---------- Chia màn ---------- */
/** Part 7: lọc theo cấu trúc đoạn (đơn/đôi/ba) như hàng nút xVP5cq_pill của bản gốc; 0 = tất cả */
const structure = ref(0)
const structures = computed(() => (props.part === 7 ? [...new Set(questions.value.map((q) => structureOf(q.group?.passage)))].sort() : []))
const pool = computed(() =>
  (onlyIds.value ? questions.value.filter((q) => onlyIds.value!.includes(q.id)) : questions.value).filter(
    (q) => !structure.value || structureOf(q.group?.passage) === structure.value,
  ),
)
function setStructure(v: number) {
  structure.value = v
  screen.value = 0
  reviewTab.value = 'all'
}
/** Mỗi màn là 1 nhóm câu (Part 3, 4, 6, 7) hoặc 1 câu lẻ */
const screens = computed(() => {
  const out: { group: QuestionGroup | null; items: { q: Question; n: number }[] }[] = []
  pool.value.forEach((q, i) => {
    const last = out[out.length - 1]
    if (q.group && last?.group?.id === q.group.id) last.items.push({ q, n: i + 1 })
    else out.push({ group: q.group ?? null, items: [{ q, n: i + 1 }] })
  })
  return out
})
const current = computed(() => screens.value[screen.value])
const currentQ = computed(() => current.value?.items[0]?.q)
const screenDone = computed(() => current.value?.items.every(({ q }) => results.value[q.id]) ?? false)
const answeredCount = computed(() => pool.value.filter((q) => results.value[q.id]).length)
const correctCount = computed(() => pool.value.filter((q) => results.value[q.id]?.correct).length)
const wrongIds = computed(() => pool.value.filter((q) => results.value[q.id] && !results.value[q.id]!.correct).map((q) => q.id))
const skippedCount = computed(() => pool.value.filter((q) => results.value[q.id]?.selected === null).length)
const percent = computed(() => (pool.value.length ? Math.round((100 * correctCount.value) / pool.value.length) : 0))
const isLast = computed(() => screen.value + 1 >= screens.value.length)
/**
 * Màu thanh dưới (đúng/sai). Bản gốc giữ class màu của lần chấm gần nhất kể cả khi thanh đang ẩn,
 * nên lúc trượt lên chỉ có chuyển động trượt, không bị đổi màu nền cùng lúc. Làm giống vậy.
 */
const footerTone = ref<'yDkUEq_footerCorrect' | 'yDkUEq_footerIncorrect'>('yDkUEq_footerIncorrect')
watch(screenDone, (done) => {
  if (done) footerTone.value = current.value!.items.every(({ q }) => results.value[q.id]?.correct) ? 'yDkUEq_footerCorrect' : 'yDkUEq_footerIncorrect'
})

/* ---------- Chế độ tập trung: ẩn sidebar khi đang làm (giống bản gốc, có nút "Hiện menu") ---------- */
const focusPref = ref(true)
useFocusMode(computed(() => phase.value === 'run' && focusPref.value))

/* ---------- Đồng hồ: đếm lên ở chế độ Học kỹ, đếm ngược 20s/câu ở chế độ Tốc độ ---------- */
const SPEED_SECONDS = 20
const elapsed = ref(0)
const left = ref(SPEED_SECONDS)
let timer: number | undefined
function tick() {
  if (phase.value !== 'run') return
  elapsed.value++
  // Part 6, 7: đếm riêng thời gian của đoạn đang làm, dừng khi nộp để tính tốc độ s/câu
  if (readingPart.value && !screenDone.value) {
    setSeconds.value++
    if (props.part === 6 && timeAttack.value && setSeconds.value >= PACE_SECONDS) void submitSet(true)
  }
  if (mode.value === 'speed' && !grouped.value && currentQ.value && !results.value[currentQ.value.id]) {
    left.value--
    if (left.value <= 0) skip(currentQ.value)
  }
}
onMounted(() => (timer = window.setInterval(tick, 1000)))
onBeforeUnmount(() => window.clearInterval(timer))
watch(screen, () => {
  left.value = SPEED_SECONDS
  setSeconds.value = 0
})

/*
 * ---------- Nhịp độ đoạn đọc (Part 6, 7) ----------
 * Bản gốc: Part 6 mục tiêu ≤ 2:00 mỗi đoạn, nhãn Nhanh (< 90s) / Đúng chuẩn (≤ 120s) / Chậm;
 * "Ép giờ" đếm ngược 120s, còn ≤ 20s thì nhãn chuyển Chậm, hết giờ tự nộp (câu chưa chọn tính bỏ qua).
 * Part 7: mục tiêu 1 phút mỗi câu, quá thì badge đổi màu.
 */
const PACE_SECONDS = 120
const setSeconds = ref(0)
const timeAttack = ref(localStorage.getItem('toeic_part6_time_attack') === '1')
function toggleTimeAttack() {
  timeAttack.value = !timeAttack.value
  localStorage.setItem('toeic_part6_time_attack', timeAttack.value ? '1' : '0')
}
const mmss = (s: number) => `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`
const pace = computed<'Ahead' | 'On Track' | 'Behind'>(() => {
  const e = setSeconds.value
  if (timeAttack.value && PACE_SECONDS - e <= 20) return 'Behind'
  return e < 90 ? 'Ahead' : e <= PACE_SECONDS ? 'On Track' : 'Behind'
})
const PACE_UI = {
  Ahead: { cls: '_7lfKXa_badgeAhead', label: 'Nhanh' },
  'On Track': { cls: '_7lfKXa_badgeOnTrack', label: 'Đúng chuẩn' },
  Behind: { cls: '_7lfKXa_badgeBehind', label: 'Chậm' },
} as const
const paceTime = computed(() => mmss(timeAttack.value ? Math.max(0, PACE_SECONDS - setSeconds.value) : setSeconds.value))
const p7Target = computed(() => (current.value?.items.length ?? 1) * 60)
const clock = computed(() => {
  const s = mode.value === 'speed' && !grouped.value ? Math.max(0, left.value) : elapsed.value
  return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`
})

/* ---------- Chấm ---------- */
async function check(q: Question, label: string) {
  const { data } = await api.post('/practice/check', { question_id: q.id, selected: label })
  results.value[q.id] = { selected: label, correct: data.correct, detail: data.question }
}
/**
 * Hết giờ ở chế độ Tốc độ, hoặc mở "Xem lời thoại" trước khi chọn: tính là bỏ qua (sai),
 * lấy lời giải qua /questions/{id}. Không có cách nào xem đáp án mà câu vẫn được tính điểm.
 */
async function skip(q: Question) {
  if (results.value[q.id]) return
  const { data } = await api.get(`/questions/${q.id}`)
  results.value[q.id] = { selected: null, correct: false, detail: data.data ?? data }
}
async function chooseSingle(q: Question, label: string) {
  if (results.value[q.id] || !q.choices.some((c) => c.label === label)) return
  if (props.part === 2 && !heard.value[q.id]) return
  await check(q, label)
}
const pickedInSet = computed(() => current.value?.items.filter(({ q }) => picks.value[q.id]).length ?? 0)
const submitting = ref(false)
/** force: hết giờ "Ép giờ" thì nộp luôn, câu chưa chọn tính là bỏ qua */
async function submitSet(force = false) {
  if (!current.value || submitting.value || screenDone.value) return
  if (!force && pickedInSet.value < current.value.items.length) return
  submitting.value = true
  try {
    await Promise.all(current.value.items.map(({ q }) => (picks.value[q.id] ? check(q, picks.value[q.id]!) : skip(q))))
    // Mở sẵn câu sai đầu tiên giống bản gốc
    reviewTab.value = current.value.items.find(({ q }) => !results.value[q.id]?.correct)?.q.id ?? 'all'
  } finally {
    submitting.value = false
  }
}

function go(i: number) {
  if (i < 0 || i >= screens.value.length) return
  screen.value = i
  reviewTab.value = 'all'
  tool.value = 'do'
  autoplay.value = true
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
function next() {
  if (!screenDone.value) return
  if (!isLast.value) return go(screen.value + 1)
  phase.value = 'done'
  markDone('practice')
  addStamp(props.part)
  window.scrollTo({ top: 0 })
}
function start() {
  phase.value = 'run'
  elapsed.value = 0
  left.value = SPEED_SECONDS
}
function retryWrong() {
  const ids = wrongIds.value
  for (const id of ids) delete results.value[id]
  for (const id of ids) delete picks.value[id]
  onlyIds.value = ids
  screen.value = 0
  start()
}
function reviewWrong() {
  const first = screens.value.findIndex((s) => s.items.some(({ q }) => wrongIds.value.includes(q.id)))
  phase.value = 'run'
  go(Math.max(0, first))
}

/* ---------- Lưu mẹo (nút "Lưu mẹo" ở Part 1, 2): cùng chỗ lưu với trang Mẹo thi ---------- */
const savedTips = ref<number[]>([])
onMounted(async () => {
  savedTips.value = auth.isLoggedIn
    ? ((await api.get('/me/tips').catch(() => null))?.data.saved ?? [])
    : JSON.parse(localStorage.getItem('saved_tips') ?? '[]')
})
function toggleTip(id: number) {
  const on = !savedTips.value.includes(id)
  savedTips.value = on ? [...savedTips.value, id] : savedTips.value.filter((x) => x !== id)
  // Đã đăng nhập lưu lên server; khách lưu ở localStorage, trang Mẹo thi sẽ đồng bộ khi đăng nhập
  if (auth.isLoggedIn) api.put(`/me/tips/${id}`, { saved: on }).catch(() => null)
  else localStorage.setItem('saved_tips', JSON.stringify(savedTips.value))
}

/* ---------- Phím tắt: A–D hoặc 1–4 chọn đáp án, Enter sang câu ---------- */
function onKey(e: KeyboardEvent) {
  if (phase.value !== 'run' || !current.value) return
  if (['INPUT', 'TEXTAREA', 'SELECT'].includes((e.target as HTMLElement).tagName)) return
  // Đang ở tab công cụ nghe thì phím chữ không chọn đáp án ẩn phía sau
  if (tool.value !== 'do') return
  const idx = 'abcd'.indexOf(e.key.toLowerCase()) >= 0 ? 'abcd'.indexOf(e.key.toLowerCase()) : '1234'.indexOf(e.key)
  if (idx >= 0) {
    const label = 'ABCD'[idx]!
    if (!grouped.value) chooseSingle(current.value.items[0]!.q, label)
    else {
      // Part nhóm: gán cho câu đầu tiên trong set chưa chọn
      const target = current.value.items.find(({ q }) => !picks.value[q.id] && !results.value[q.id])
      if (target) picks.value[target.q.id] = label
    }
  } else if (e.key === 'Enter') {
    e.preventDefault()
    if (screenDone.value) next()
    else if (grouped.value) submitSet()
  }
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))

/* ---------- Hiển thị ---------- */
/** Tách câu Part 5/6 theo chỗ trống (____ hoặc -------) để tô ô trống giống bản gốc */
const BLANK = /_{2,}|-{4,}/
const sentenceParts = (stem: string) => stem.split(BLANK)
const choiceText = (q: Question, label: string | null | undefined) => (label ? optText(q, label) : '')
/** Part 1, 2: chữ của đáp án chỉ có trong lời giải (sau khi chấm), trước đó hiện (A), (B)... */
const optText = (q: Question, label: string) => (results.value[q.id]?.detail.choices.find((c) => c.label === label)?.text ?? q.choices.find((c) => c.label === label)?.text) || `(${label})`
const twoCol = (q: Question) => q.choices.every((c) => (c.text ?? '').length <= 28)
function singleClass(q: Question, label: string) {
  const r = results.value[q.id]
  if (!r) return ''
  if (label === r.detail.answer) return 'njkbDa_correct'
  return label === r.selected ? 'njkbDa_incorrect' : 'njkbDa_disabled'
}
function groupClass(q: Question, label: string) {
  const r = results.value[q.id]
  if (!r) return picks.value[q.id] === label ? 'cVP28G_selected' : ''
  if (label === r.detail.answer) return 'cVP28G_correct'
  return label === r.selected ? 'cVP28G_incorrect' : 'cVP28G_dimmed'
}
const detailOpen = ref<Record<number, boolean>>({})
/** Lời thoại / bản dịch của nhóm chỉ có sau khi chấm: lấy từ kết quả của câu đầu tiên trong set */
const reviewedGroup = computed(() => (screenDone.value ? current.value?.items.map(({ q }) => results.value[q.id]?.detail.group).find(Boolean) ?? null : null))
const shownGroup = computed(() => reviewedGroup.value ?? current.value?.group ?? null)
const transcriptOpen = ref(false)
const passages = computed(() => (shownGroup.value?.passage ?? '').split(/\n-{3,}\n/).filter(Boolean))
const rangeLabel = computed(() => {
  const items = current.value?.items ?? []
  return items.length > 1 ? `Câu ${items[0]!.n}–${items[items.length - 1]!.n}` : `Câu ${items[0]?.n ?? 1}`
})
const reviewTab = ref<number | 'all'>('all')

/* ---------- Công cụ nghe Part 3, 4 (giống bản gốc) ---------- */
const listeningPart = computed(() => props.part === 3 || props.part === 4)
/** Part 6, 7 dùng màn đọc riêng (ReadingSet) theo markup gốc _7lfKXa / bUxhVG */
const readingPart = computed(() => props.part === 6 || props.part === 7)
/** Câu đang chọn trong màn đọc (ReadingSet báo lên) */
const activeId = ref(0)
const unitWord = computed(() => (props.part === 7 ? 'Bài' : props.part === 6 ? 'Đoạn' : 'Set'))
const tool = ref<'do' | 'dictation' | 'shadow' | 'transcript'>('do')
/** "Câu 32 - 34" như tiêu đề các tab của bản gốc */
const rangeSpaced = computed(() => rangeLabel.value.replace('–', ' - '))
const kindLabel = computed(() => (props.part === 3 ? 'Hội thoại' : 'Bài nói'))
/**
 * Lời thoại cho tab Đọc nhại / Xem lời thoại. Trước khi nộp: lấy chữ từ API (không có đáp án, không có bản dịch).
 * Sau khi nộp: dùng lời thoại có trong kết quả chấm để hiện kèm bản dịch từng lượt nói.
 */
const preLines = ref<TranscriptLine[]>([])
watch([tool, () => current.value?.group?.id], async ([t, gid]) => {
  if (t === 'do' || !gid || !listeningPart.value) return
  preLines.value = await loadLines('group', gid).catch(() => [])
})
const toolLines = computed(() =>
  reviewedGroup.value?.transcript ? parseDialogue(reviewedGroup.value.transcript, reviewedGroup.value.translation) : preLines.value,
)

/**
 * "Đọc trước 8s": bật thì mỗi set mới có 8 giây đọc lướt câu hỏi rồi audio tự phát.
 * Lưu lựa chọn ở localStorage để lần sau vẫn bật, giống bản gốc.
 */
const PREREAD_SECONDS = 8
const preread = ref(localStorage.getItem('preread_8s') === '1')
const prereadLeft = ref(0)
const groupAudio = ref<InstanceType<typeof TmAudio> | null>(null)
let prereadTimer: number | undefined
function stopPreread() {
  window.clearInterval(prereadTimer)
  prereadLeft.value = 0
}
function startPreread() {
  stopPreread()
  if (!preread.value || !listeningPart.value || phase.value !== 'run' || screenDone.value || tool.value !== 'do') return
  prereadLeft.value = PREREAD_SECONDS
  prereadTimer = window.setInterval(() => {
    if (--prereadLeft.value <= 0) playNow()
  }, 1000)
}
function playNow() {
  stopPreread()
  groupAudio.value?.play()
}
function togglePreread() {
  preread.value = !preread.value
  localStorage.setItem('preread_8s', preread.value ? '1' : '0')
  startPreread()
}
watch([screen, phase], startPreread)
watch(tool, (t) => t !== 'do' && stopPreread())
onBeforeUnmount(stopPreread)
const visibleItems = computed(() => (current.value?.items ?? []).filter(({ q }) => !screenDone.value || reviewTab.value === 'all' || q.id === reviewTab.value))
const setCorrect = computed(() => current.value?.items.filter(({ q }) => results.value[q.id]?.correct).length ?? 0)

const title = computed(() => (category.value ? catLabel(category.value) : testTitle.value ? `${testTitle.value} · Part ${props.part}` : `Luyện trộn Part ${props.part}`))
const stat = computed(() => (category.value ? topicStat(stats.value, props.part, category.value) : null))
const status = computed(() => (category.value ? topicStatus(stats.value, props.part, category.value) : null))
const landing = computed(() => (testSlug.value ? '/de-thi' : `/luyen-tap/part/${props.part}`))
</script>

<template>
  <!-- ===== Đang tải / lỗi ===== -->
  <div v-if="phase === 'loading'" class="njkbDa_container">
    <p v-if="loadError" class="Qjk8aq_mutedNote">Không tải được câu hỏi: {{ loadError }}</p>
    <div v-else class="njkbDa_loading">Đang lấy câu hỏi...</div>
  </div>

  <!-- ===== Không có câu ===== -->
  <div v-else-if="!questions.length" class="njkbDa_container">
    <div class="Qjk8aq_emptyState">
      <span class="Qjk8aq_emptyIcon"><TmIcon :d="I.book" :size="32" /></span>
      <h2>Chưa có câu nào cho mục này</h2>
      <p>Kho câu hỏi chưa có câu thuộc Part / chuyên đề này. Hãy nhập thêm đề hoặc chọn chuyên đề khác.</p>
      <RouterLink class="Qjk8aq_primaryBtnSm" :to="landing"><span>Chọn chuyên đề khác</span></RouterLink>
    </div>
  </div>

  <!-- ===== Giới thiệu ===== -->
  <div v-else-if="phase === 'intro'" class="njkbDa_container">
    <div class="njkbDa_main">
      <div class="Dvqpqa_introCard">
        <div class="Dvqpqa_introHeader">
          <span class="Dvqpqa_introBadge">Part {{ part }} · {{ category ? catLabel(category) : info.name }}</span>
          <h1 class="Dvqpqa_introTitle">{{ category ? `Chuyên đề: ${catLabel(category)}` : title }}</h1>
          <p class="Dvqpqa_introSubtitle">
            {{ grouped ? `${screens.length} đoạn (${questions.length} câu)` : `${questions.length} câu` }}
            {{ testSlug ? `của Part ${part} trong đề, đúng thứ tự` : category ? 'chọn ngẫu nhiên từ kho câu của chuyên đề' : `chọn ngẫu nhiên từ mọi chuyên đề của Part ${part}` }}, chấm và giải thích ngay sau mỗi {{ grouped ? 'đoạn' : 'câu' }}.
          </p>
        </div>
        <div class="Dvqpqa_metricsRow">
          <div class="Dvqpqa_metricItem"><span class="Dvqpqa_metricVal">{{ questions.length }}</span><span class="Dvqpqa_metricLabel">Câu hỏi</span></div>
          <div class="Dvqpqa_metricDivider" />
          <div class="Dvqpqa_metricItem"><span class="Dvqpqa_metricVal">{{ mode === 'speed' && !grouped ? '20s/câu' : 'Tự do' }}</span><span class="Dvqpqa_metricLabel">Thời gian</span></div>
          <div class="Dvqpqa_metricDivider" />
          <div class="Dvqpqa_metricItem"><span class="Dvqpqa_metricVal">{{ stat?.total ?? 0 }}</span><span class="Dvqpqa_metricLabel">Câu đã làm</span></div>
          <div class="Dvqpqa_metricDivider" />
          <div class="Dvqpqa_metricItem"><span class="Dvqpqa_metricVal">{{ stat ? `${stat.accuracy}%` : '–' }}</span><span class="Dvqpqa_metricLabel">Tỉ lệ đúng</span></div>
        </div>
        <div v-if="status" class="njkbDa_introProgressRow">
          <span class="njkbDa_introProgressLabel">Tiến độ chuyên đề</span>
          <span class="RHQXDa_chip" :data-status="status">{{ STATUS_LABEL[status] }}{{ stat ? ` · ${stat.total} câu` : '' }}</span>
          <span class="njkbDa_introProgressCount">Đúng {{ stat?.correct ?? 0 }}/{{ stat?.total ?? 0 }}</span>
        </div>
        <RouterLink v-if="part >= 5 && part <= 6" class="njkbDa_introLessonCard" to="/hoc/ngu-phap">
          <TmIcon :d="I.grammar" :size="18" />
          <span><strong>Chưa chắc lý thuyết? Ôn ngữ pháp trước</strong><small>Đọc nhanh chủ điểm ngữ pháp rồi quay lại đúng bài luyện này.</small></span>
          <TmIcon :d="I.chevronRight" />
        </RouterLink>
        <div v-if="!grouped" class="njkbDa_introModeGrid" role="radiogroup" aria-label="Chế độ luyện">
          <button type="button" role="radio" :aria-checked="mode === 'study'" class="njkbDa_introModeCard" :class="{ njkbDa_introModeCardActive: mode === 'study' }" @click="mode = 'study'">
            <span class="njkbDa_introModeTitle"><TmIcon :d="I.bookOpen" :size="16" /> Học kỹ</span>
            <span class="njkbDa_introModeDesc">Không giới hạn thời gian, có lời giải chi tiết sau mỗi câu.</span>
          </button>
          <button type="button" role="radio" :aria-checked="mode === 'speed'" class="njkbDa_introModeCard" :class="{ njkbDa_introModeCardActive: mode === 'speed' }" @click="mode = 'speed'">
            <span class="njkbDa_introModeTitle"><TmIcon :d="I.clock" :size="16" /> Tốc độ 20s</span>
            <span class="njkbDa_introModeDesc">20 giây mỗi câu, hết giờ tính là sai. Tập nhịp làm bài trong phòng thi.</span>
          </button>
        </div>
        <div class="Dvqpqa_introActionRow">
          <RouterLink class="Dvqpqa_introBackBtn" :to="landing"><TmIcon :d="I.arrowLeft" /><span>{{ testSlug ? 'Về kho đề' : 'Chọn chuyên đề khác' }}</span></RouterLink>
          <button type="button" class="Dvqpqa_introStartBtn" @click="start"><TmIcon :d="I.play" /><span>Bắt đầu làm bài</span></button>
        </div>
      </div>
    </div>
  </div>

  <!-- ===== Kết quả ===== -->
  <div v-else-if="phase === 'done'" class="njkbDa_container">
    <div class="njkbDa_finishedDashboard animate-slide-up">
      <header class="RvezwW_summary">
        <h1 class="RvezwW_title">Hoàn thành Part {{ part }}!</h1>
        <div class="RvezwW_outcome">
          <p class="RvezwW_score" :aria-label="`Đúng ${correctCount} trên ${pool.length} câu`"><strong>{{ correctCount }}</strong><span>/{{ pool.length }}</span> câu đúng</p>
          <strong class="RvezwW_percent">{{ percent }}%</strong>
        </div>
        <div class="RvezwW_bar" aria-hidden="true">
          <span class="RvezwW_correct" :style="{ flex: `${correctCount} 1 0%` }" />
          <span class="RvezwW_wrong" :style="{ flex: `${pool.length - correctCount - skippedCount} 1 0%` }" />
          <span class="RvezwW_skipped" :style="{ flex: `${skippedCount} 1 0%` }" />
        </div>
        <dl class="RvezwW_legend">
          <div><dt><i class="RvezwW_correct" />Đúng</dt><dd>{{ correctCount }}</dd></div>
          <div><dt><i class="RvezwW_wrong" />Sai</dt><dd>{{ pool.length - correctCount - skippedCount }}</dd></div>
          <div><dt><i class="RvezwW_skipped" />Bỏ qua</dt><dd>{{ skippedCount }}</dd></div>
        </dl>
        <div class="RvezwW_signature">
          <span>{{ title }}</span>
          <p class="pwFNgW_brandMark" aria-hidden="true">TOEIC Practice · đã nhận dấu {{ info.place }}</p>
        </div>
      </header>

      <section class="pxnReq_card" aria-label="Bước tiếp theo">
        <p class="pxnReq_why">{{ wrongIds.length ? 'Xem từng câu để tìm chỗ bạn đã bỏ sót.' : 'Đúng hết rồi! Thử một lượt mới hoặc chuyển chuyên đề.' }}</p>
        <button v-if="wrongIds.length" type="button" class="btn-primary pxnReq_primary" @click="reviewWrong"><TmIcon :d="I.fileText" :size="18" /> Xem lời giải {{ wrongIds.length }} câu sai</button>
        <button v-else type="button" class="btn-primary pxnReq_primary" @click="load"><TmIcon :d="I.rotate" :size="18" /> Luyện lượt mới</button>
        <RouterLink class="pxnReq_quiet" :to="landing">Tiếp tục: chọn chuyên đề khác của Part {{ part }} <TmIcon :d="I.arrowRight" /></RouterLink>
        <details class="pxnReq_more">
          <summary class="pxnReq_moreSummary"><span>Luyện thêm / Lựa chọn khác</span><TmIcon :d="I.chevronDown" /></summary>
          <div class="pxnReq_moreList">
            <button v-if="wrongIds.length" type="button" class="pxnReq_moreItem" @click="retryWrong"><TmIcon :d="I.rotate" /> Làm lại {{ wrongIds.length }} câu sai</button>
            <button type="button" class="pxnReq_moreItem" @click="load"><TmIcon :d="I.bookOpen" /> Luyện tiếp một lượt mới</button>
            <button type="button" class="pxnReq_moreItem" @click="phase = 'run'; go(0)"><TmIcon :d="I.fileText" /> Xem tất cả đáp án</button>
            <RouterLink class="pxnReq_moreItem" to="/tien-do"><TmIcon :d="I.target" /> Xem kỹ năng còn yếu</RouterLink>
            <RouterLink class="pxnReq_moreItem" to="/hom-nay"><TmIcon :d="I.home" /> Về trang Hôm nay</RouterLink>
          </div>
        </details>
      </section>

      <section v-if="category" class="f7P2da_card" aria-labelledby="session-topic-progress-title">
        <h2 id="session-topic-progress-title" class="f7P2da_title">Tiến độ dạng bài</h2>
        <ul class="f7P2da_list">
          <li class="f7P2da_row">
            <div class="f7P2da_head">
              <strong class="f7P2da_label">{{ catLabel(category) }}</strong>
              <span v-if="status" class="RHQXDa_chip" :data-status="status">{{ STATUS_LABEL[status] }}</span>
            </div>
            <p class="f7P2da_line">lần này {{ correctCount }}/{{ pool.length }} ({{ percent }}%){{ stat ? ` · khi thi thử: ${stat.correct}/${stat.total} câu đúng` : ' · chưa có số liệu từ đề thi' }}</p>
            <p class="f7P2da_meta">Số liệu chuyên đề lấy từ các đề thi bạn đã nộp.</p>
          </li>
        </ul>
      </section>
    </div>
  </div>

  <!-- ===== Làm bài ===== -->
  <div
    v-else-if="current"
    :class="part === 6 ? ['_7lfKXa_pageContainer', screenDone ? '_7lfKXa_pageContainerWithFooter' : ''] : part === 7 ? ['bUxhVG_pageContainer', screenDone ? 'bUxhVG_pageContainerWithFooter' : ''] : grouped ? 'cVP28G_container' : part === 1 ? 'JxckKq_container' : part === 2 ? 'fwTVeG_container' : 'njkbDa_container'" data-study-session>
    <header class="_8ejEjq_topBar">
      <div class="_8ejEjq_row">
        <div class="_8ejEjq_left">
          <RouterLink class="_8ejEjq_backLink" aria-label="Thoát về trang Part" :to="landing"><TmIcon :d="I.arrowLeft" /><span class="_8ejEjq_backText">Thoát</span></RouterLink>
          <h1 class="_8ejEjq_title">
            <RouterLink class="_8ejEjq_partName" :to="landing" :title="title">
              <span aria-hidden="true" class="_8ejEjq_landmark" :style="{ backgroundImage: `url(${JOURNEY[part]})` }" />Part {{ part }} <TmIcon :d="I.chevronRight" />
            </RouterLink>
            <span class="sr-only">: {{ info.name }}</span>
            <span class="_8ejEjq_meta">
              <template v-if="part === 7"><span class="bUxhVG_topCountRange"><span class="bUxhVG_topCountWord">Câu</span> {{ rangeLabel.replace('Câu ', '').replace('–', '-') }} · </span><span class="bUxhVG_topCountWord">Bài</span> {{ screen + 1 }}/{{ screens.length }}</template>
              <template v-else-if="part === 6">Đoạn {{ screen + 1 }}/{{ screens.length }}<span class="_7lfKXa_sourceWrap"><span class="_7lfKXa_subtitleSep"> · </span><span class="_7lfKXa_source">{{ rangeLabel }}</span></span></template>
              <template v-else-if="grouped">Set {{ screen + 1 }}/{{ screens.length }}<span class="cVP28G_range"> · {{ rangeLabel }}</span></template>
              <template v-else><span class="njkbDa_countLabel">Câu </span>{{ screen + 1 }}/{{ screens.length }}</template>
            </span>
          </h1>
          <span
            v-if="part === 6" class="_7lfKXa_pacingBar" :data-status="pace" title="Mục tiêu: ≤ 2:00 cho mỗi đoạn"
            :aria-label="`Thời gian ${paceTime}, mục tiêu tối đa 2 phút, ${PACE_UI[pace].label}`"
          >
            <span class="_7lfKXa_pacingTime"><TmIcon :d="I.clock" :size="14" />{{ paceTime }}</span>
            <span class="_7lfKXa_pacingTarget">/ 2:00</span>
            <span class="_7lfKXa_pacingBadge" :class="PACE_UI[pace].cls">{{ PACE_UI[pace].label }}</span>
          </span>
          <span v-else-if="part === 7 && !screenDone" class="bUxhVG_targetPaceBadge" :class="{ bUxhVG_targetPaceLate: setSeconds > p7Target }" :title="`Mục tiêu: dưới ${p7Target / 60} phút (${current?.items.length} câu)`">
            <TmIcon :d="I.clock" :size="12" /> <span class="bUxhVG_usedTime">{{ mmss(setSeconds) }}</span><span class="bUxhVG_targetText">/ {{ p7Target / 60 }}p</span>
          </span>
        </div>
        <div class="_8ejEjq_actions">
          <button
            v-if="part === 6" type="button" class="_7lfKXa_timeAttackToggle" :class="{ _7lfKXa_timeAttackToggleActive: timeAttack }" :aria-pressed="timeAttack"
            title="Chế độ đếm ngược thời gian mục tiêu 120s" :aria-label="timeAttack ? 'Tắt đếm ngược 2 phút' : 'Bật đếm ngược 2 phút'" @click="toggleTimeAttack"
          ><TmIcon :d="I.zap" :size="15" /><span class="_7lfKXa_timeAttackText">Ép giờ</span></button>
          <div v-if="!readingPart" class="njkbDa_timerSection" :class="{ njkbDa_timerSectionWarning: mode === 'speed' && !grouped && left <= 5 }" :title="mode === 'speed' ? 'Còn lại cho câu này' : 'Thời gian đã làm'">
            <span class="njkbDa_timerIcon"><TmIcon :d="I.clock" /></span>
            <span class="njkbDa_timerText" :class="{ njkbDa_timerTextWarning: mode === 'speed' && !grouped && left <= 5 }">{{ clock }}</span>
          </div>
          <button type="button" class="NWoweW_toggle" :class="{ NWoweW_toggleOn: focusPref }" :aria-pressed="focusPref" @click="focusPref = !focusPref">
            <TmIcon :d="focusPref ? I.minimize : I.maximize" :size="15" />
            <span class="NWoweW_label">{{ focusPref ? 'Hiện menu' : 'Tập trung' }}</span>
          </button>
        </div>
      </div>
      <div class="_8ejEjq_meter">
        <div class="_8ejEjq_progressTrack" role="progressbar" :aria-valuemax="pool.length" :aria-valuenow="answeredCount">
          <div class="_8ejEjq_progressFill" :style="{ width: `${(100 * answeredCount) / pool.length}%` }">
            <svg class="_8ejEjq_train" viewBox="0 0 28 16" aria-hidden="true"><path fill="#193f43" d="M0 2h13v10H0zM14 1h9v2h-1v3h1V4h3v3l2 5H14z" /><path fill="#ffc35c" d="M1 4h11v4H1zm15-1h4v4h-4z" /><path fill="#eb6441" d="M0 8h13v3H0zm14 0h12l1 3H14z" /><path stroke="#193f43" stroke-width="2" d="M4 3v5m4-5v5" /><path fill="#14363a" d="M1 12a2 2 0 1 0 4 0m3 0a2 2 0 1 0 4 0m3 0a3 3 0 1 0 6 0m1 0a2 2 0 1 0 4 0" /></svg>
          </div>
        </div>
        <span aria-hidden="true">Đã chọn {{ answeredCount }}/{{ pool.length }}</span>
      </div>
    </header>

    <!-- Part 7: lọc cấu trúc đoạn (chỉ hiện khi bộ câu có từ 2 loại trở lên) -->
    <div v-if="part === 7 && structures.length > 1" class="xVP5cq_row" role="group" aria-label="Cấu trúc đoạn">
      <button type="button" class="xVP5cq_pill" :class="{ xVP5cq_pillOn: !structure }" :aria-pressed="!structure" @click="setStructure(0)">Tất cả</button>
      <button v-for="k in structures" :key="k" type="button" class="xVP5cq_pill" :class="{ xVP5cq_pillOn: structure === k }" :aria-pressed="structure === k" @click="setStructure(k)">{{ STRUCTURE_LABEL[k] }}</button>
    </div>

    <!-- ----- Part 1, 2: bố cục riêng theo bản gốc ----- -->
    <Part1Card
      v-if="part === 1 && currentQ" :q="currentQ" :n="screen + 1" :result="results[currentQ.id]"
      :tip-saved="savedTips.includes(currentQ.id)" :autoplay="autoplay"
      @choose="chooseSingle(currentQ, $event)" @reveal="skip(currentQ)" @save-tip="toggleTip(currentQ.id)"
    />
    <Part2Card
      v-else-if="part === 2 && currentQ" :q="currentQ" :n="screen + 1" :result="results[currentQ.id]"
      :heard="!!heard[currentQ.id]" :tip-saved="savedTips.includes(currentQ.id)" :autoplay="autoplay"
      @choose="chooseSingle(currentQ, $event)" @reveal="skip(currentQ)" @heard="heard[currentQ.id] = true" @save-tip="toggleTip(currentQ.id)"
    />

    <!-- ----- Part 5: một câu mỗi màn ----- -->
    <div v-else-if="!grouped && currentQ" class="njkbDa_main">
      <div class="njkbDa_workspace">
        <div class="njkbDa_questionCard">
          <div class="njkbDa_cardHeader">
            <div class="njkbDa_cardHeaderGroup"><span v-if="currentQ.category" class="njkbDa_categoryBadge">{{ catLabel(currentQ.category) }}</span></div>
            <div class="njkbDa_cardHeaderGroup"><BookmarkButton :question-id="currentQ.id" /></div>
          </div>
          <img v-if="currentQ.image_url" :src="currentQ.image_url" alt="Tranh của câu hỏi" class="cVP28G_graphicImage" style="max-height: 20rem; width: auto; border-radius: 12px" />
          <TmAudio v-if="currentQ.audio_url" :key="currentQ.audio_url" :src="currentQ.audio_url" :title="`Audio câu ${screen + 1}`" />
          <div class="njkbDa_sentenceBlock">
            <p v-if="currentQ.stem" class="njkbDa_sentence">
              <template v-for="(seg, i) in sentenceParts(currentQ.stem)" :key="i">
                <span v-if="i > 0" class="njkbDa_blankFill" :class="{ njkbDa_blankFilled: results[currentQ.id] }">{{ results[currentQ.id] ? choiceText(currentQ, results[currentQ.id]!.detail.answer) : '___' }}</span>{{ seg }}
              </template>
            </p>
            <p v-else class="njkbDa_sentence">{{ part === 1 ? 'Nghe 4 câu mô tả và chọn câu đúng với bức tranh.' : 'Nghe câu hỏi và chọn câu đáp phù hợp nhất.' }}</p>
          </div>
          <div class="njkbDa_optionsGrid" :class="{ njkbDa_optionsTwoCol: twoCol(currentQ) }">
            <button
              v-for="c in currentQ.choices" :key="c.label" type="button" class="njkbDa_optionBtn" :class="singleClass(currentQ, c.label)"
              :disabled="!!results[currentQ.id]" :aria-pressed="results[currentQ.id]?.selected === c.label" @click="chooseSingle(currentQ, c.label)"
            >
              <span class="njkbDa_optionLetter Z6gZxG_letter">{{ c.label }}</span>
              <span class="njkbDa_optionText">{{ optText(currentQ, c.label) }}</span>
              <TmIcon v-if="singleClass(currentQ, c.label) === 'njkbDa_incorrect'" :d="I.x" :size="18" />
              <TmIcon v-if="singleClass(currentQ, c.label) === 'njkbDa_correct'" :d="I.checkCircle" :size="18" />
            </button>
          </div>
        </div>

        <div v-if="results[currentQ.id]" class="njkbDa_explanationBoard">
          <div class="njkbDa_resultStrip" :class="results[currentQ.id]!.correct ? 'njkbDa_resultStripOk' : 'njkbDa_resultStripBad'" role="status">
            <span class="njkbDa_resultIcon" aria-hidden="true"><TmIcon :d="results[currentQ.id]!.correct ? I.checkCircle : I.x" :size="20" /></span>
            <div class="njkbDa_resultText">
              <strong class="njkbDa_resultTitle">{{ results[currentQ.id]!.correct ? 'Chính xác!' : results[currentQ.id]!.selected ? 'Chưa đúng' : 'Hết giờ' }}</strong>
              <span class="njkbDa_resultDetail">
                <template v-if="results[currentQ.id]!.selected">Bạn chọn ({{ results[currentQ.id]!.selected }}) {{ choiceText(currentQ, results[currentQ.id]!.selected) }} · </template>Đáp án là ({{ results[currentQ.id]!.detail.answer }}) {{ choiceText(currentQ, results[currentQ.id]!.detail.answer) }}
              </span>
              <span v-if="results[currentQ.id]!.detail.tip" class="njkbDa_resultWhy">{{ results[currentQ.id]!.detail.tip }}</span>
            </div>
          </div>
          <div class="IDeLyq_insight">
            <div v-if="results[currentQ.id]!.detail.explanation" class="IDeLyq_reason">
              <strong class="IDeLyq_label">Vì sao chọn {{ results[currentQ.id]!.detail.answer }}?</strong>
              <div style="white-space: pre-line">{{ results[currentQ.id]!.detail.explanation }}</div>
            </div>
            <details class="IDeLyq_more" :open="!results[currentQ.id]!.detail.explanation">
              <summary>Xem lời giải đầy đủ<TmIcon :d="I.chevronDown" /></summary>
              <div class="IDeLyq_sections">
                <div v-if="results[currentQ.id]!.detail.transcript" style="white-space: pre-line"><b>Lời thoại:</b> {{ results[currentQ.id]!.detail.transcript }}</div>
                <div v-if="results[currentQ.id]!.detail.translation"><b>Dịch nghĩa:</b> {{ results[currentQ.id]!.detail.translation }}</div>
                <div v-if="results[currentQ.id]!.detail.tip"><b>Mẹo giải nhanh:</b> {{ results[currentQ.id]!.detail.tip }}</div>
                <div v-if="results[currentQ.id]!.detail.vocabulary"><b>Từ vựng ăn điểm:</b> {{ results[currentQ.id]!.detail.vocabulary }}</div>
              </div>
            </details>
            <ReportButton :key="currentQ.id" :question-id="currentQ.id" />
          </div>
          <div class="njkbDa_reviewRow">
            <RouterLink class="njkbDa_stepLessonLink" to="/hoc/so-tay">Câu sai được lưu vào Sổ tay khi bạn làm đề thi →</RouterLink>
          </div>
        </div>
      </div>
    </div>

    <!-- ----- Part 3, 4: tab công cụ nghe thay cho phần làm bài ----- -->
    <!-- ----- Part 6, 7: màn đọc tách đôi ----- -->
    <ReadingSet
      v-else-if="readingPart && current.group" :part="part" :group="shownGroup" :items="current.items" :picks="picks" :results="results"
      :done="screenDone" :submitting="submitting" :seconds="setSeconds" @pick="(id, l) => (picks[id] = l)" @submit="submitSet" @active="(id) => (activeId = id)"
    />

    <template v-else-if="tool !== 'do' && current.group">
      <div class="cVP28G_modeTabs" role="group" aria-label="Chế độ luyện">
        <button type="button" class="cVP28G_modeTabBtn" aria-pressed="false" @click="tool = 'do'"><TmIcon :d="I.trophy" :size="16" /> Làm bài</button>
        <button type="button" class="cVP28G_modeTabBtn" :class="{ cVP28G_activeModeTab: tool === 'dictation' }" :aria-pressed="tool === 'dictation'" @click="tool = 'dictation'"><TmIcon :d="I.headphones" :size="16" /> Chép chính tả</button>
        <button type="button" class="cVP28G_modeTabBtn" :class="{ cVP28G_activeModeTab: tool === 'shadow' }" :aria-pressed="tool === 'shadow'" @click="tool = 'shadow'"><TmIcon :d="I.mic" :size="16" /> Đọc nhại</button>
        <button type="button" class="cVP28G_modeTabBtn" :class="{ cVP28G_activeModeTab: tool === 'transcript' }" :aria-pressed="tool === 'transcript'" @click="tool = 'transcript'"><TmIcon :d="I.fileText" :size="16" /> Xem lời thoại</button>
      </div>
      <div class="cVP28G_toolCard" :class="{ cVP28G_shadowCard: tool === 'shadow' }">
        <DictationPanel
          v-if="tool === 'dictation'" source="group" :id="current.group.id" :part="part"
          :title="`Chép chính tả ${kindLabel} (${rangeSpaced})`" @back="tool = 'do'"
        />
        <template v-else>
          <!-- Lời thoại là bài nghe, không phải đáp án: bản gốc cho xem trước khi nộp, chỉ nhắc nên làm bài trước -->
          <div v-if="!screenDone" class="JP3jZW_note" role="note">
            <span>Lời thoại có thể lộ đáp án. Nếu đang luyện nghe, hãy nghe và trả lời trước.</span>
            <button type="button" class="JP3jZW_backBtn" @click="tool = 'do'">Về làm bài</button>
          </div>
          <ShadowPanel v-if="tool === 'shadow'" :lines="practiceLines(toolLines)" :part="part" />
          <ListenTranscript v-else :lines="toolLines" :title="`Lời thoại tương tác (${rangeSpaced})`" dictatable @dictate="tool = 'dictation'" />
        </template>
      </div>
    </template>

    <!-- ----- Part 3, 4, 6, 7: một set mỗi màn ----- -->
    <div v-else class="cVP28G_workspace">
      <section class="cVP28G_setCard" :aria-label="part <= 4 ? 'Đoạn hội thoại' : 'Đoạn văn'">
        <div class="cVP28G_setCardHead">
          <div class="cVP28G_chips">
            <span class="cVP28G_chip">{{ rangeLabel }}</span>
            <button v-if="!listeningPart && reviewedGroup?.transcript" type="button" class="cVP28G_inlineModeBtn" @click="transcriptOpen = !transcriptOpen"><TmIcon :d="I.fileText" :size="14" /> {{ transcriptOpen ? 'Ẩn lời thoại' : 'Xem lời thoại' }}</button>
          </div>
          <div v-if="listeningPart && current.group" class="cVP28G_inlineModes" role="group" aria-label="Chế độ luyện bổ sung">
            <button type="button" class="cVP28G_inlineModeBtn" @click="tool = 'dictation'"><TmIcon :d="I.headphones" :size="14" /> Chép chính tả</button>
            <button type="button" class="cVP28G_inlineModeBtn" @click="tool = 'shadow'"><TmIcon :d="I.mic" :size="14" /> Đọc nhại</button>
            <button
              v-if="!screenDone" type="button" class="cVP28G_inlineModeBtn" :aria-pressed="preread"
              :style="preread ? { borderColor: 'var(--primary)', color: 'var(--primary)' } : undefined" @click="togglePreread"
            >Đọc trước {{ PREREAD_SECONDS }}s{{ preread ? ' (Bật)' : '' }}</button>
            <button type="button" class="cVP28G_inlineModeBtn" @click="tool = 'transcript'"><TmIcon :d="I.fileText" :size="14" /> Xem lời thoại</button>
          </div>
        </div>
        <div
          v-if="prereadLeft > 0" role="status"
          style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; padding: 8px 12px; border-radius: 10px; border: 1px solid var(--primary-border, rgba(99, 102, 241, 0.35)); background: var(--primary-soft, rgba(99, 102, 241, 0.08)); font-size: 0.84rem"
        >
          <span><strong>Đọc lướt {{ current.items.length }} câu hỏi trước khi nghe:</strong> audio tự phát sau <strong>{{ prereadLeft }}s</strong></span>
          <button type="button" class="cVP28G_inlineModeBtn" @click="playNow">Phát ngay</button>
        </div>
        <TmAudio
          v-if="shownGroup?.audio_url" ref="groupAudio" :key="shownGroup.audio_url" :src="shownGroup.audio_url"
          :title="`Audio ${kindLabel} (${rangeSpaced})`" :skip="listeningPart ? 3 : 5" hotkeys
        />
        <a v-if="shownGroup?.image_url" class="cVP28G_graphicWrapper" :href="shownGroup.image_url" target="_blank" rel="noopener" title="Bấm để xem ảnh cỡ lớn">
          <img class="cVP28G_graphicImage" :src="shownGroup.image_url" alt="Hình của đoạn" />
        </a>
        <div v-for="(p, i) in passages" :key="i" class="cVP28G_contextBanner" style="white-space: pre-line; font-style: normal; align-items: flex-start">{{ p }}</div>
        <div v-if="!passages.length" class="cVP28G_contextBanner">
          <TmIcon :d="I.mapPin" :size="16" />
          <span>Questions {{ current.items[0]!.n }} through {{ current.items[current.items.length - 1]!.n }} refer to the following {{ part === 3 ? 'conversation' : part === 4 ? 'talk' : 'text' }}.</span>
        </div>
        <div v-if="transcriptOpen && reviewedGroup?.transcript" class="cVP28G_transcriptScrollArea" style="white-space: pre-line">{{ reviewedGroup.transcript }}</div>
        <details v-if="!listeningPart && reviewedGroup?.translation" class="cVP28G_strategy"><summary>Bản dịch</summary><p style="white-space: pre-line">{{ reviewedGroup.translation }}</p></details>
        <details v-if="!screenDone" class="cVP28G_strategy">
          <summary>{{ part <= 4 ? `Đọc lướt ${current.items.length} câu trước khi nghe` : 'Đọc câu hỏi trước, rồi tìm trong đoạn' }}</summary>
          Tìm từ khóa quan trọng trong từng câu hỏi.<span class="cVP28G_strategyKeys"> Phím tắt: <kbd>A</kbd>–<kbd>D</kbd> hoặc <kbd>1</kbd>–<kbd>4</kbd> chọn đáp án, <kbd>Enter</kbd> nộp set.</span>
        </details>
      </section>

      <section class="cVP28G_questionsCol" aria-label="Câu hỏi">
        <template v-if="screenDone">
          <div class="cVP28G_setResult" :class="setCorrect === current.items.length ? 'cVP28G_setResultOk' : 'cVP28G_setResultBad'" role="status">
            <span class="cVP28G_setResultIcon"><TmIcon :d="setCorrect === current.items.length ? I.checkCircle : I.alertCircle" :size="20" /></span>
            <div>
              <strong>Đúng {{ setCorrect }}/{{ current.items.length }} câu</strong>
              <span>{{ setCorrect === current.items.length ? 'Tuyệt! Xem lại lời giải nếu muốn, rồi sang set tiếp theo.' : 'Xem lời giải từng câu bên dưới, mở lời thoại để tìm chỗ nghe/đọc nhầm.' }}</span>
            </div>
          </div>
          <div v-if="current.items.length > 1" class="cVP28G_reviewTabs" role="group" aria-label="Xem lại từng câu">
            <button
              v-for="{ q, n } in current.items" :key="q.id" type="button" class="cVP28G_reviewTabBtn" :aria-pressed="reviewTab === q.id"
              :class="[reviewTab === q.id ? 'cVP28G_reviewTabActive' : '', results[q.id]?.correct ? 'cVP28G_reviewTabCorrect' : 'cVP28G_reviewTabIncorrect']" @click="reviewTab = q.id"
            >
              <span>Câu {{ n }}</span><span class="cVP28G_tabResultBadge">{{ results[q.id]?.correct ? 'Đúng' : 'Sai' }}</span>
            </button>
            <button type="button" class="cVP28G_reviewTabBtn" :class="{ cVP28G_reviewTabActive: reviewTab === 'all' }" :aria-pressed="reviewTab === 'all'" @click="reviewTab = 'all'">Xem cả {{ current.items.length }} câu</button>
          </div>
        </template>

        <div class="cVP28G_questionsList">
          <article v-for="{ q, n } in visibleItems" :key="q.id" class="cVP28G_questionItem">
            <div class="cVP28G_questionHead">
              <span class="cVP28G_qBadge">{{ n }}</span>
              <span v-if="q.category" class="cVP28G_chip">{{ catLabel(q.category) }}</span>
              <span class="cVP28G_guessSlot" style="display: inline-flex; align-items: center; gap: 4px"><BookmarkButton :question-id="q.id" /></span>
            </div>
            <h2 v-if="q.stem" class="cVP28G_questionTitle">{{ q.stem }}</h2>
            <div class="cVP28G_optionsCol" role="group" :aria-label="`Đáp án câu ${n}`">
              <button
                v-for="c in q.choices" :key="c.label" type="button" class="cVP28G_optionBtn" :class="groupClass(q, c.label)"
                :disabled="!!results[q.id]" :aria-pressed="picks[q.id] === c.label" @click="picks[q.id] = c.label"
              >
                <span class="cVP28G_optionLetter Z6gZxG_letter">{{ c.label }}</span>
                <span class="cVP28G_optionText">{{ c.text }}</span>
                <span v-if="groupClass(q, c.label) === 'cVP28G_correct'" class="cVP28G_markOk" role="img" aria-label="Đáp án đúng"><TmIcon :d="I.check" /></span>
                <span v-if="groupClass(q, c.label) === 'cVP28G_incorrect'" class="cVP28G_markBad" role="img" aria-label="Bạn chọn sai"><TmIcon :d="I.x" /></span>
              </button>
            </div>
            <div v-if="results[q.id]" class="cVP28G_feedback">
              <p class="cVP28G_resultLine" :class="results[q.id]!.correct ? 'cVP28G_resultOk' : 'cVP28G_resultBad'">{{ results[q.id]!.correct ? 'Chính xác' : `Chưa đúng · đáp án là ${results[q.id]!.detail.answer}` }}</p>
              <div class="IDeLyq_insight">
                <div v-if="results[q.id]!.detail.explanation" class="IDeLyq_reason">
                  <strong class="IDeLyq_label">Vì sao chọn {{ results[q.id]!.detail.answer }}?</strong>
                  <div style="white-space: pre-line">{{ results[q.id]!.detail.explanation }}</div>
                </div>
                <details v-if="results[q.id]!.detail.translation || results[q.id]!.detail.tip || results[q.id]!.detail.vocabulary" class="IDeLyq_more" :open="detailOpen[q.id]" @toggle="detailOpen[q.id] = ($event.target as HTMLDetailsElement).open">
                  <summary>Xem lời giải đầy đủ<TmIcon :d="I.chevronDown" /></summary>
                  <div class="IDeLyq_sections">
                    <div v-if="results[q.id]!.detail.translation"><b>Dịch nghĩa:</b> {{ results[q.id]!.detail.translation }}</div>
                    <div v-if="results[q.id]!.detail.tip"><b>Mẹo giải nhanh:</b> {{ results[q.id]!.detail.tip }}</div>
                    <div v-if="results[q.id]!.detail.vocabulary"><b>Từ vựng ăn điểm:</b> {{ results[q.id]!.detail.vocabulary }}</div>
                  </div>
                </details>
                <ReportButton :question-id="q.id" />
              </div>
            </div>
          </article>
        </div>

        <div v-if="!screenDone" class="cVP28G_submitBar">
          <button type="button" class="cVP28G_submitBtn" :disabled="pickedInSet < current.items.length || submitting" @click="submitSet()">
            Nộp bài Set này ({{ pickedInSet }}/{{ current.items.length }} câu)<kbd class="cVP28G_kbd">Enter</kbd>
          </button>
        </div>
      </section>
    </div>

    <!-- Thanh số câu (dock) -->
    <nav class="yHONba_nav yHONba_dock" :class="{ njkbDa_questionNav: !grouped && part >= 5, bUxhVG_qStrip: part === 7 }" aria-label="Chuyển câu">
      <button type="button" class="yHONba_arrow" :disabled="screen === 0" :aria-label="grouped ? 'Set trước' : 'Câu trước'" @click="go(screen - 1)"><TmIcon :d="I.arrowLeft" /></button>
      <div class="yHONba_strip" role="group" aria-label="Chọn câu">
        <div v-for="(s, si) in screens" :key="si" class="yHONba_group">
          <span v-if="grouped" class="yHONba_groupLabel" aria-hidden="true">{{ unitWord }} {{ si + 1 }}</span>
          <button
            v-for="{ q, n } in s.items" :key="q.id" type="button" class="yHONba_num"
            :class="{ yHONba_numDone: results[q.id], yHONba_numWrong: results[q.id] && !results[q.id]!.correct, yHONba_numCorrect: results[q.id]?.correct, yHONba_numCurrent: readingPart ? q.id === activeId : si === screen }"
            :aria-current="si === screen ? 'step' : undefined" :aria-label="`Câu ${n}`" @click="go(si)"
          >{{ n }}</button>
        </div>
      </div>
      <button type="button" class="yHONba_arrow" :disabled="isLast || !screenDone" :aria-label="grouped ? 'Set sau' : 'Câu sau'" @click="go(screen + 1)"><TmIcon :d="I.arrowRight" /></button>
    </nav>

    <!-- Thanh dưới: chỉ hiện khi màn hiện tại đã chấm -->
    <div class="yDkUEq_footer yDkUEq_footerCompact" :class="[screenDone ? 'yDkUEq_footerVisible' : 'yDkUEq_footerHidden', footerTone]" :aria-hidden="!screenDone">
      <div class="yDkUEq_actionArea">
        <button class="yDkUEq_nextBtnCompact" type="button" @click="next">
          {{ isLast ? 'Xem kết quả' : readingPart ? 'Đoạn văn tiếp theo' : grouped ? 'Set tiếp theo' : 'Câu tiếp theo' }}
          <span class="yDkUEq_kbdHint" style="opacity: 0.7; font-size: 0.85em; margin-left: 2px">(Enter)</span>
        </button>
      </div>
    </div>
  </div>
</template>
