<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import type { Question, QuestionGroup } from '@/api/types'
import BookmarkButton from '@/components/practice/BookmarkButton.vue'
import ClozeReview from '@/components/practice/ClozeReview.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { catLabel } from '@/lib/categories'
import type { RunResult } from '@/lib/practice'
import { blankContext, parsePassages, quotedPhrases, splitExplanation, STRUCTURE_LABEL } from '@/lib/reading'
import { I } from '@/lib/tmIcons'

/**
 * Màn đọc Part 6 (module gốc _7lfKXa) và Part 7 (module gốc bUxhVG): đoạn văn bên trái, phiếu trả lời bên phải.
 * - Part 6: chỗ trống trong bài là ô số bấm được, bấm thì nhảy tới câu tương ứng; nộp xong ô hiện đáp án
 *   (đúng tô xanh, sai gạch lựa chọn của mình và ghi đáp án đúng).
 * - Part 7: thanh công cụ có "Tô vàng" để tự bôi chỗ quan trọng; nộp xong có "Soi vị trí trong bài"
 *   tìm cụm trích dẫn trong lời giải và làm nổi bật trong đoạn văn.
 * Sau khi nộp, cột phải thay bằng phần "Giải thích chi tiết" (thẻ mở/đóng từng câu), giống bản gốc.
 * Component chỉ hiển thị: lựa chọn tạm và việc nộp bài vẫn do PartRun giữ để dùng chung phím tắt, thanh số câu.
 */
const props = defineProps<{
  part: number
  group: QuestionGroup | null
  items: { q: Question; n: number }[]
  picks: Record<number, string>
  results: Record<number, RunResult | undefined>
  done: boolean
  submitting: boolean
}>()
const emit = defineEmits<{ pick: [id: number, label: string]; submit: []; active: [id: number] }>()

/** Tiền tố class của module gốc: hai màn có cùng tên class, chỉ khác hash */
const p = computed(() => (props.part === 6 ? '_7lfKXa' : 'bUxhVG'))
const c = (name: string) => `${p.value}_${name}`

const passages = computed(() => parsePassages(props.group?.passage))
const rangeText = computed(() => {
  const first = props.items[0]?.n ?? 1
  const last = props.items[props.items.length - 1]?.n ?? first
  return first === last ? `${first}` : `${first}-${last}`
})
/** Tiêu đề kiểu đề thật; dữ liệu không có thì tự ghép theo số câu của set */
const fallbackTitle = computed(() => `Questions ${rangeText.value} refer to the following ${props.part === 6 ? 'text' : passages.value.length > 1 ? 'documents' : 'text'}.`)
const picked = computed(() => props.items.filter(({ q }) => props.picks[q.id]).length)
const correctCount = computed(() => props.items.filter(({ q }) => props.results[q.id]?.correct).length)

/* ---------- Câu đang làm (viền đậm ở phiếu, ô trống đậm ở bài) ---------- */
const active = ref(0)
// Báo câu đang chọn cho PartRun để thanh số câu bên dưới chỉ tô đậm đúng câu đó, như bản gốc
watch(active, (i) => props.items[i] && emit('active', props.items[i]!.q.id), { immediate: true })
const sheet = ref<HTMLElement | null>(null)
const cards = ref<Record<number, boolean>>({})
watch(
  () => props.items[0]?.q.id,
  () => {
    active.value = 0
    emit('active', props.items[0]?.q.id ?? 0)
    cards.value = {}
    evidence.value = null
    cloze.value = bilingual.value = false
  },
)
// Nộp xong: mở sẵn thẻ của câu sai đầu tiên giống bản gốc
watch(
  () => props.done,
  (d) => {
    if (!d) return
    const wrong = props.items.findIndex(({ q }) => !props.results[q.id]?.correct)
    cards.value = wrong >= 0 ? { [props.items[wrong]!.q.id]: true } : {}
  },
  { immediate: true },
)
function focusItem(i: number) {
  active.value = i
  const item = props.items[i]
  if (!item) return
  if (props.done) cards.value[item.q.id] = true
  nextTick(() => sheet.value?.querySelector(`[data-item="${item.q.id}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }))
}
function choose(i: number, label: string) {
  const item = props.items[i]!
  emit('pick', item.q.id, label)
  active.value = i
  // Chọn xong tự sang câu chưa làm kế tiếp, đỡ phải cuộn
  const nextOpen = props.items.findIndex(({ q }, k) => k > i && !props.picks[q.id] && q.id !== item.q.id)
  if (nextOpen >= 0) active.value = nextOpen
}
const twoCol = (q: Question) => q.choices.every((ch) => (ch.text ?? '').length <= 28)
const text = (r: RunResult | undefined, label: string | null | undefined) => (label ? (r?.detail.choices.find((ch) => ch.label === label)?.text ?? '') : '')

/* ---------- Ô trống Part 6 ---------- */
function blankState(i: number) {
  const item = props.items[i]
  if (!item) return { cls: [], label: `Chỗ trống ${i + 1}` }
  const r = props.results[item.q.id]
  const cls = [c('blank')]
  if (i === active.value) cls.push(c('activeBlank'))
  if (r) cls.push(c('hasAnswer'), r.correct ? c('correctBlank') : c('wrongBlank'))
  return { cls, label: r ? `Chỗ trống ${i + 1}: xem giải thích` : `Chỗ trống ${i + 1}, ${props.picks[item.q.id] ? `đã chọn ${props.picks[item.q.id]}` : 'chưa chọn'}` }
}
/** Chữ hiện trong ô trống: số (kèm lựa chọn tạm) trước khi nộp; đáp án đúng / đáp án sửa sau khi nộp */
function blankView(i: number): { kind: 'open' | 'ok' | 'bad'; label?: string; answer?: string; selected?: string } {
  const item = props.items[i]
  const r = item ? props.results[item.q.id] : undefined
  if (!item || !r) {
    const pick = item ? props.picks[item.q.id] : undefined
    return { kind: 'open', label: pick ? `${i + 1} · ${pick}` : `${i + 1}` }
  }
  return { kind: r.correct ? 'ok' : 'bad', answer: text(r, r.detail.answer), selected: text(r, r.selected) }
}
const ctx = (i: number) => blankContext(props.group?.passage, i)
/** Đáp án là cả câu (đã có dấu chấm) thì bỏ dấu chấm ngay sau chỗ trống để khỏi thành ".." */
const afterKey = (i: number, answer: string) => {
  const after = ctx(i)?.after ?? ''
  return /[.!?]$/.test(answer.trim()) ? after.replace(/^\s*[.!?]/, '') : after
}

/* ---------- Cỡ chữ và nền giấy ấm (O91r5W_control) ---------- */
const scale = ref(Number(localStorage.getItem('reading_scale')) || 1)
const paper = ref(localStorage.getItem('reading_paper') === 'warm')
function setScale(v: number) {
  scale.value = Math.round(Math.min(1.4, Math.max(0.85, v)) * 100) / 100
  localStorage.setItem('reading_scale', String(scale.value))
}
// Nền giấy ấm đổi biến màu ở :root (CSS gốc: :root[data-reading-paper=warm]), nên phải gỡ khi rời màn đọc
watch(paper, (on) => {
  localStorage.setItem('reading_paper', on ? 'warm' : '')
  if (on) document.documentElement.dataset.readingPaper = 'warm'
  else delete document.documentElement.dataset.readingPaper
}, { immediate: true })
onBeforeUnmount(() => delete document.documentElement.dataset.readingPaper)

const bilingual = ref(false)
/** Part 7 sau khi nộp: "Ôn từ trong bài" thay đoạn văn bằng bài che từ (ClozeReview) */
const cloze = ref(false)
const plainText = computed(() => (props.group?.passage ?? '').replace(/\n-{3,}\n/g, '\n\n'))
/** Lời giải tách phần lý do và ghi chú từng lựa chọn ("- (B) ...") */
const explain = (q: Question) => splitExplanation(props.results[q.id]?.detail.explanation)
/** Ghi chú của các lựa chọn còn lại (trừ lựa chọn đã hiện ở "Lưu ý về ...") cho mục "Xem lời giải đầy đủ" */
const otherNotes = (q: Question) => {
  const r = props.results[q.id]
  return Object.entries(explain(q).notes).filter(([l]) => r?.correct || l !== r?.selected)
}

/* ---------- Tô vàng (Part 7) ---------- */
const highlightOn = ref(false)
const passageBox = ref<HTMLElement | null>(null)
/** Bôi đen một đoạn rồi thả chuột: bọc bằng <mark>. Bấm vào chỗ đã tô để gỡ. */
function onMouseUp() {
  if (!highlightOn.value) return
  const sel = window.getSelection()
  if (!sel || sel.isCollapsed || !sel.rangeCount) return
  const range = sel.getRangeAt(0)
  if (!passageBox.value?.contains(range.commonAncestorContainer)) return
  const mark = document.createElement('mark')
  mark.className = 'bUxhVG_userHighlight'
  try {
    range.surroundContents(mark) // lỗi nếu vùng chọn cắt ngang thẻ khác (vd. chữ đậm): bỏ qua cho an toàn
  } catch {
    /* vùng chọn qua nhiều thẻ */
  }
  sel.removeAllRanges()
}
function onPassageClick(e: MouseEvent) {
  const el = e.target as HTMLElement
  if (el.tagName === 'MARK' && el.classList.contains('bUxhVG_userHighlight')) el.replaceWith(...Array.from(el.childNodes))
}

/* ---------- Soi vị trí trong bài (Part 7, sau khi nộp) ---------- */
const evidence = ref<{ id: number; phrase: string } | null>(null)
const norm = (s: string) => s.toLowerCase().replace(/[“”]/g, '"').replace(/[‘’]/g, "'")
function evidencePhrase(q: Question) {
  const all = norm(props.group?.passage ?? '')
  return quotedPhrases(props.results[q.id]?.detail.explanation).find((ph) => all.includes(norm(ph))) ?? null
}
function locate(q: Question) {
  const ph = evidencePhrase(q)
  if (!ph) return
  evidence.value = evidence.value?.id === q.id ? null : { id: q.id, phrase: ph }
  nextTick(() => passageBox.value?.querySelector('.bUxhVG_evidenceHighlight')?.scrollIntoView({ behavior: 'smooth', block: 'center' }))
}
/** Cắt một mẩu chữ thành phần thường và phần trùng cụm bằng chứng để bọc <mark> */
function pieces(t: string): { t: string; hit: boolean }[] {
  const ph = evidence.value?.phrase
  if (!ph) return [{ t, hit: false }]
  const at = norm(t).indexOf(norm(ph))
  if (at < 0) return [{ t, hit: false }]
  return [
    { t: t.slice(0, at), hit: false },
    { t: t.slice(at, at + ph.length), hit: true },
    { t: t.slice(at + ph.length), hit: false },
  ]
}
</script>

<template>
  <div :class="[c('splitView'), done && part === 6 ? '_7lfKXa_splitViewAnswered' : '']">
    <!-- ===== Bài đọc ===== -->
    <section :class="part === 6 ? '_7lfKXa_passageSection' : 'bUxhVG_leftPanel'" aria-label="Bài đọc" :style="{ '--passage-font-scale': scale }">
      <div :class="part === 6 ? '_7lfKXa_panelHead' : 'bUxhVG_passageToolbarWrap'">
        <div :class="part === 7 ? 'bUxhVG_passageToolbar' : ''" :style="part === 6 ? 'display: contents' : ''">
          <span v-if="part === 6" class="_7lfKXa_panelHint">{{ done ? 'Chạm vào ô để xem giải thích' : 'Chạm vào ô số để nhảy nhanh tới câu' }}</span>
          <div v-else class="bUxhVG_passageToolbarLeft"><span class="bUxhVG_structureChip">{{ STRUCTURE_LABEL[Math.min(3, passages.length || 1)] }}</span></div>
          <div :class="part === 7 ? 'bUxhVG_passageToolbarRight' : ''" :style="part === 6 ? 'display: contents' : ''">
            <div class="O91r5W_control" role="group" aria-label="Tùy chỉnh hiển thị bài đọc">
              <button type="button" class="O91r5W_btn" aria-label="Giảm cỡ chữ" title="Giảm cỡ chữ" :disabled="scale <= 0.85" @click="setScale(scale - 0.05)">A-</button>
              <button type="button" class="O91r5W_valueBtn" :aria-label="`Cỡ chữ hiện tại ${Math.round(scale * 100)}%, bấm để đặt lại 100%`" title="Đặt lại 100%" @click="setScale(1)">{{ Math.round(scale * 100) }}%</button>
              <button type="button" class="O91r5W_btn" aria-label="Tăng cỡ chữ" title="Tăng cỡ chữ" :disabled="scale >= 1.4" @click="setScale(scale + 0.05)">A+</button>
              <button type="button" class="O91r5W_btn" :class="{ O91r5W_activePill: paper }" :aria-pressed="paper" :title="paper ? 'Tắt nền giấy ấm' : 'Bật nền giấy ấm dịu mắt khi đọc lâu'" @click="paper = !paper">Giấy ấm</button>
            </div>
            <button
              v-if="part === 7" type="button" class="bUxhVG_highlightBtn" :class="{ bUxhVG_highlightBtnOn: highlightOn }" :aria-pressed="highlightOn"
              title="Bật để tô vàng: bôi đen đoạn cần tô, bấm vào chỗ đã tô để gỡ" @click="highlightOn = !highlightOn"
            >Tô vàng</button>
          </div>
        </div>
      </div>

      <div v-if="part === 7 && done" class="bUxhVG_reviewBar" role="group" aria-label="Ôn lại bài đọc">
        <button v-if="group?.translation" type="button" class="bUxhVG_reviewBtn" :class="{ bUxhVG_reviewBtnActive: bilingual }" :aria-pressed="bilingual" @click="bilingual = !bilingual"><TmIcon :d="I.bookOpen" :size="14" /> Song ngữ</button>
        <button type="button" class="bUxhVG_reviewBtn" :class="{ bUxhVG_reviewBtnActive: cloze }" :aria-pressed="cloze" @click="cloze = !cloze"><TmIcon :d="I.type" :size="14" /> {{ cloze ? 'Đọc bài gốc' : 'Ôn từ trong bài' }}</button>
      </div>

      <!-- Ôn từ trong bài: một thẻ, giữ tiêu đề của văn bản đầu, nội dung là bài che từ -->
      <article v-if="part === 7 && cloze" class="bUxhVG_passageCard">
        <div class="bUxhVG_passageHeader">
          <div v-if="passages[0]?.type" class="bUxhVG_passageBadgeRow"><span class="bUxhVG_passageTypeBadge">{{ passages[0]!.type }}</span></div>
          <h2 class="bUxhVG_passageTitle">{{ passages[0]?.title ?? fallbackTitle }}</h2>
        </div>
        <div class="bUxhVG_passageContent"><ClozeReview :key="group?.id" :text="plainText" /></div>
      </article>
      <div v-else ref="passageBox" @mouseup="onMouseUp" @click="onPassageClick">
        <template v-for="(ps, pi) in passages" :key="`${group?.id}-${pi}`">
          <!-- Part 6: tiêu đề + chữ, không bọc thẻ -->
          <template v-if="part === 6">
            <h2 class="_7lfKXa_passageTitle">{{ ps.title ?? fallbackTitle }}</h2>
            <div class="_7lfKXa_passageText" role="group">
              <p v-for="(para, k) in ps.paras" :key="k">
                <template v-for="(line, li) in para" :key="li">
                  <br v-if="li > 0" />
                  <template v-for="(seg, si) in line" :key="si">
                    <b v-if="seg.kind === 'bold'">{{ seg.text }}</b>
                    <template v-else-if="seg.kind === 'text'">{{ seg.text }}</template>
                    <span
                      v-else :class="blankState(seg.blank!).cls" role="button" tabindex="0" :aria-label="blankState(seg.blank!).label"
                      @click="focusItem(seg.blank!)" @keydown.enter.prevent="focusItem(seg.blank!)"
                    >
                      <template v-if="blankView(seg.blank!).kind === 'open'">{{ blankView(seg.blank!).label }}</template>
                      <template v-else-if="blankView(seg.blank!).kind === 'ok'">{{ blankView(seg.blank!).answer }}</template>
                      <span v-else class="_7lfKXa_correctionText">
                        <del v-if="blankView(seg.blank!).selected">{{ blankView(seg.blank!).selected }}</del>
                        <span class="_7lfKXa_correctionAnswer">{{ blankView(seg.blank!).answer }}</span>
                      </span>
                    </span>
                  </template>
                </template>
              </p>
            </div>
          </template>
          <!-- Part 7: mỗi văn bản một thẻ -->
          <article v-else class="bUxhVG_passageCard" :style="pi > 0 ? 'margin-top: 14px' : ''">
            <div class="bUxhVG_passageHeader">
              <div v-if="ps.type || passages.length > 1" class="bUxhVG_passageBadgeRow">
                <span class="bUxhVG_passageTypeBadge" :class="{ bUxhVG_passageTypeBadgeMulti: passages.length > 1 }">{{ ps.type ?? `Văn bản ${pi + 1}` }}</span>
              </div>
              <h2 v-if="pi === 0" class="bUxhVG_passageTitle">{{ ps.title ?? fallbackTitle }}</h2>
            </div>
            <div class="bUxhVG_passageContent">
              <div class="bUxhVG_passageText" role="group">
                <p v-for="(para, k) in ps.paras" :key="k">
                  <template v-for="(line, li) in para" :key="li">
                    <br v-if="li > 0" />
                    <template v-for="(seg, si) in line" :key="si">
                      <b v-if="seg.kind === 'bold'">{{ seg.text }}</b>
                      <template v-else-if="seg.kind === 'text'">
                        <template v-for="(pc, x) in pieces(seg.text ?? '')" :key="x"><mark v-if="pc.hit" class="bUxhVG_evidenceHighlight">{{ pc.t }}</mark><template v-else>{{ pc.t }}</template></template>
                      </template>
                    </template>
                  </template>
                </p>
              </div>
            </div>
          </article>
        </template>
        <div v-if="!passages.length" :class="c('passageText')">Đọc đoạn văn và trả lời các câu hỏi.</div>
        <!-- Song ngữ: bản dịch cả đoạn, chỉ có sau khi nộp -->
        <div v-if="bilingual && group?.translation" :class="c('passageText')" style="margin-top: 14px; padding-top: 12px; border-top: 1px dashed var(--border); color: var(--text-secondary); white-space: pre-line">{{ group.translation }}</div>
      </div>
    </section>

    <!-- ===== Phiếu trả lời (trước khi nộp) ===== -->
    <section v-if="!done" ref="sheet" :class="[part === 6 ? '_7lfKXa_questionSection' : 'bUxhVG_rightPanel', c('answerSheet')]" aria-label="Câu hỏi">
      <div :class="c('groupedQuestionsWrap')">
        <div :class="c('questionsList')">
          <article
            v-for="({ q, n }, i) in items" :key="q.id" :data-item="q.id" :class="[c('questionItem'), i === active ? c('questionItemActive') : '']"
            @focusin="active = i"
          >
            <div :class="c('qItemHead')">
              <span :class="[c('qBadge'), picks[q.id] ? c('qBadgeDone') : '']">{{ n }}</span>
              <span v-if="part === 6" class="_7lfKXa_blankTag">Chỗ trống {{ i + 1 }}</span>
              <span v-else-if="q.category" class="bUxhVG_typeChip">{{ catLabel(q.category) }}</span>
              <span :class="part === 6 ? '_7lfKXa_qTools' : 'bUxhVG_qItemTools'"><BookmarkButton :question-id="q.id" /></span>
            </div>
            <h2 v-if="part === 7 && q.stem" class="bUxhVG_qText"><span>{{ q.stem }}</span></h2>
            <div :class="[c('optionsList'), twoCol(q) ? c('optionsTwoCol') : '']" role="group" :aria-label="part === 6 ? `Đáp án câu ${n} (chỗ trống ${i + 1})` : `Đáp án câu ${n}`">
              <button
                v-for="ch in q.choices" :key="ch.label" type="button" :class="[c('optionBtn'), picks[q.id] === ch.label ? c('selectedOption') : '']"
                :aria-pressed="picks[q.id] === ch.label" :aria-label="`${ch.label}. ${ch.text}`" @click="choose(i, ch.label)"
              >
                <span :class="[c('optionLetter'), 'Z6gZxG_letter']">{{ ch.label }}</span>
                <span :class="c('optionText')">{{ ch.text }}</span>
              </button>
            </div>
          </article>
        </div>
      </div>
      <div :class="c('submitBar')">
        <button type="button" :class="c('submitBtn')" :disabled="picked < items.length || submitting" @click="emit('submit')">
          Nộp bài đoạn này ({{ picked }}/{{ items.length }} câu)
        </button>
      </div>
    </section>

    <!-- ===== Giải thích chi tiết (sau khi nộp) ===== -->
    <section v-else ref="sheet" :class="part === 6 ? '_7lfKXa_questionSection' : 'bUxhVG_rightPanel'" aria-label="Giải thích">
      <div :class="c('reviewSection')" role="group">
        <!-- Part 6: dải kết quả + chấm số -->
        <div v-if="part === 6" class="_7lfKXa_resultStrip">
          <span class="_7lfKXa_resultStripLabel">Kết quả đoạn này · đúng {{ correctCount }}/{{ items.length }}</span>
          <button v-if="group?.translation" type="button" class="_7lfKXa_bilingualChip" :aria-pressed="bilingual" @click="bilingual = !bilingual">Song ngữ</button>
          <div class="_7lfKXa_resultDots">
            <button
              v-for="({ q }, i) in items" :key="q.id" type="button" :class="['_7lfKXa_resultDot', results[q.id]?.correct ? '_7lfKXa_resultDotOk' : '_7lfKXa_resultDotBad']"
              :aria-label="`Chỗ trống ${i + 1}: ${results[q.id]?.correct ? 'đúng' : 'chưa đúng'}. Xem giải thích`" @click="focusItem(i)"
            >{{ i + 1 }}</button>
          </div>
        </div>
        <h2 v-if="part === 6" class="_7lfKXa_reviewTitle">Giải thích chi tiết</h2>
        <!-- Part 7: tiêu đề + điểm của set -->
        <div v-else class="bUxhVG_setResult">
          <div class="bUxhVG_setResultTop"><h2 class="bUxhVG_reviewTitle">Giải thích chi tiết</h2></div>
          <div class="bUxhVG_setResultLine">
            <span class="bUxhVG_setScoreChip" :class="correctCount === items.length ? 'bUxhVG_setScoreAll' : correctCount ? 'bUxhVG_setScoreSome' : 'bUxhVG_setScoreNone'">{{ correctCount }}/{{ items.length }} câu đúng</span>
            <div class="bUxhVG_resultDots" role="group" aria-label="Đi tới giải thích từng câu">
              <button
                v-for="({ q, n }, i) in items" :key="q.id" type="button" :class="['bUxhVG_resultDot', results[q.id]?.correct ? 'bUxhVG_resultDotOk' : 'bUxhVG_resultDotBad']"
                :aria-label="`Câu ${n}: ${results[q.id]?.correct ? 'đúng' : 'chưa đúng'}`" @click="focusItem(i)"
              ><span>{{ n }}</span></button>
            </div>
          </div>
        </div>

        <div :class="c('explanationsList')">
          <details
            v-for="({ q, n }, i) in items" :key="q.id" :data-item="q.id"
            :class="[c('explanationCard'), part === 6 ? (results[q.id]?.correct ? '_7lfKXa_exCorrect' : '_7lfKXa_exWrong') : results[q.id]?.correct ? 'bUxhVG_exCardOk' : 'bUxhVG_exCardBad']"
            :open="cards[q.id]" @toggle="cards[q.id] = ($event.target as HTMLDetailsElement).open"
          >
            <summary :class="c('exHeader')">
              <template v-if="part === 6">
                <span class="_7lfKXa_exBadge"><TmIcon :d="results[q.id]?.correct ? I.check : I.x" :size="14" /></span>
                <span class="_7lfKXa_exHeadText">
                  <span class="_7lfKXa_exNumber">Chỗ trống {{ i + 1 }} · Câu {{ n }}<span v-if="q.category" class="_7lfKXa_exTag">{{ catLabel(q.category) }}</span></span>
                  <span v-if="results[q.id]?.correct" class="_7lfKXa_badgeCorrect">Đúng · {{ text(results[q.id], results[q.id]!.detail.answer) }}</span>
                  <span v-else class="_7lfKXa_badgeWrong">Chưa đúng · đáp án {{ results[q.id]?.detail.answer }}</span>
                </span>
                <span class="_7lfKXa_exChevron"><TmIcon :d="I.chevronDown" :size="18" /></span>
              </template>
              <template v-else>
                <span class="bUxhVG_exStatus"><TmIcon :d="results[q.id]?.correct ? I.check : I.x" :size="14" /></span>
                <span class="bUxhVG_exNumber">Q{{ n }}</span>
                <span v-if="q.category" class="bUxhVG_typeChip">{{ catLabel(q.category) }}</span>
                <span :class="results[q.id]?.correct ? 'bUxhVG_badgeCorrect' : 'bUxhVG_badgeWrong'">{{ results[q.id]?.correct ? 'Đúng' : 'Chưa đúng' }}</span>
                <span class="bUxhVG_exToggleHint">{{ cards[q.id] ? 'Thu gọn' : 'Xem giải thích' }}</span>
                <span class="bUxhVG_exChevron"><TmIcon :d="I.chevronDown" :size="18" /></span>
              </template>
            </summary>

            <div v-if="results[q.id]" :class="part === 6 ? '_7lfKXa_exContent' : 'bUxhVG_exBody'">
              <!-- Part 6: câu chứa chỗ trống, điền sẵn đáp án đúng -->
              <template v-if="part === 6">
                <p v-if="ctx(i)" class="_7lfKXa_exContext">
                  {{ ctx(i)!.before }}<mark class="_7lfKXa_exContextKey">{{ text(results[q.id], results[q.id]!.detail.answer) }}</mark>{{ afterKey(i, text(results[q.id], results[q.id]!.detail.answer)) }}
                </p>
                <p v-if="results[q.id]!.detail.translation" class="_7lfKXa_exContextVi">{{ results[q.id]!.detail.translation }}</p>
              </template>
              <template v-else>
                <h3 class="bUxhVG_exQText"><span>{{ q.stem }}</span></h3>
                <p v-if="results[q.id]!.detail.translation" class="bUxhVG_exQVi">{{ results[q.id]!.detail.translation }}</p>
              </template>

              <div class="IDeLyq_readingAnswer">
                <div class="IDeLyq_correct"><b>Đáp án {{ results[q.id]!.detail.answer }}</b> <span>{{ text(results[q.id], results[q.id]!.detail.answer) }}</span></div>
                <div v-if="!results[q.id]!.correct" class="IDeLyq_incorrect">
                  {{ results[q.id]!.selected ? `Bạn chọn ${results[q.id]!.selected} ·` : 'Bạn bỏ qua câu này' }} <span>{{ text(results[q.id], results[q.id]!.selected) }}</span>
                </div>
                <div class="IDeLyq_insight">
                  <div v-if="explain(q).reason" class="IDeLyq_reason">
                    <strong class="IDeLyq_label">Vì sao chọn {{ results[q.id]!.detail.answer }}?</strong>
                    <div style="white-space: pre-line">{{ explain(q).reason }}</div>
                  </div>
                  <!-- Lưu ý về lựa chọn sai của người học, lấy từ dòng "- (X) ..." của lời giải -->
                  <div v-if="!results[q.id]!.correct && results[q.id]!.selected && explain(q).notes[results[q.id]!.selected!]" class="IDeLyq_miss">
                    <strong class="IDeLyq_label">Lưu ý về {{ results[q.id]!.selected }}</strong>
                    <div>{{ explain(q).notes[results[q.id]!.selected!] }}</div>
                  </div>
                  <details v-if="results[q.id]!.detail.tip || results[q.id]!.detail.vocabulary || otherNotes(q).length" class="IDeLyq_more">
                    <summary>Xem lời giải đầy đủ<TmIcon :d="I.chevronDown" /></summary>
                    <div class="IDeLyq_sections">
                      <div v-for="[label, note] in otherNotes(q)" :key="label" class="IDeLyq_option"><strong>{{ label }}</strong><div>{{ note }}</div></div>
                      <div v-if="results[q.id]!.detail.tip"><b>Mẹo giải nhanh:</b> {{ results[q.id]!.detail.tip }}</div>
                      <div v-if="results[q.id]!.detail.vocabulary"><b>Từ vựng ăn điểm:</b> {{ results[q.id]!.detail.vocabulary }}</div>
                    </div>
                  </details>
                </div>
                <details class="IDeLyq_more">
                  <summary>So sánh các lựa chọn<TmIcon :d="I.chevronDown" /></summary>
                  <div class="IDeLyq_sections">
                    <div v-for="ch in results[q.id]!.detail.choices" :key="ch.label" class="IDeLyq_option">
                      <strong>{{ ch.label }}</strong>
                      <div><span>{{ ch.text }}</span><div v-if="explain(q).notes[ch.label]">{{ explain(q).notes[ch.label] }}</div></div>
                    </div>
                  </div>
                </details>
              </div>

              <div v-if="part === 7 && evidencePhrase(q)" class="bUxhVG_evidenceActionRow">
                <button
                  type="button" class="bUxhVG_evidenceLocateBtn" :class="{ bUxhVG_evidenceLocateBtnActive: evidence?.id === q.id }" :aria-pressed="evidence?.id === q.id"
                  title="Định vị và làm nổi bật câu chứa bằng chứng trong bài đọc" @click="locate(q)"
                ><TmIcon :d="I.search" :size="14" /><span>Soi vị trí trong bài</span></button>
              </div>
            </div>
          </details>
        </div>
      </div>
    </section>
  </div>
</template>
