<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '@/api/client'
import type { Word } from '@/api/types'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'
import { reviewWord, saveWordStatus, shuffle, speak } from '@/lib/words'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'

/**
 * Phiên học flashcard. Luồng và markup (wiCtla_session*, QpmAZW_*, wiCtla_finished*) chép từ phiên gốc:
 *  1. Mỗi từ: thẻ giới thiệu -> chọn nghĩa đúng.
 *  2. Vòng "Nhắc lại": điền từ vào câu ví dụ (nếu câu có chứa từ) hoặc gõ từ tiếng Anh.
 *     Trả lời sai thì từ quay lại cuối hàng đợi một lần nữa.
 *  3. Màn hoàn thành: số từ đúng ở lượt đầu, từ từng sai, bảng kết quả.
 * Từ đúng hết các lượt -> "đã thuộc", còn lại -> "đang học" (ôn lại ở phiên sau).
 */
type Kind = 'intro' | 'meaning' | 'gap' | 'type' | 'pickword'
interface Step { word: Word; kind: Kind; repeat: number }

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const words = ref<Word[]>([])
const extra = ref<Word[]>([]) // kho đáp án nhiễu
const queue = ref<Step[]>([])
const pos = ref(0)
const loading = ref(true)
const streak = ref(0)

const picked = ref<string | null>(null) // đáp án đã chọn/gõ ở bước hiện tại
const typed = ref('')
const hint = ref(false)
const startedAt = ref(0)
const answerMs = ref(0)
const autoPlay = ref(localStorage.getItem('vocab_autoplay') !== '0')

/** Kết quả theo từ: lượt đầu (đúng?, thời gian) và có sai ở lượt nào không */
const first = ref<Record<number, { ok: boolean; ms: number }>>({})
const missed = ref<Record<number, boolean>>({})
const done = ref<Record<number, boolean>>({})
let combo = 0
const comboMax = ref(0)

const step = computed(() => queue.value[pos.value])
const word = computed(() => step.value?.word)
const finished = computed(() => !loading.value && words.value.length > 0 && pos.value >= queue.value.length)
const doneCount = computed(() => Object.keys(done.value).length)
const reviewCount = computed(() => words.value.filter((w) => w.status === 'learning').length)

async function load(list?: Word[]) {
  loading.value = true
  const size = Number(route.query.size ?? localStorage.getItem('vocab_session_size') ?? 10)
  const topic = (route.query.topic as string) || localStorage.getItem('vocab_topic') || undefined
  words.value = list ?? (await api.get('/words/session', { params: { limit: size, topic } })).data.data
  if (!extra.value.length) extra.value = (await api.get('/words/random', { params: { limit: 30 } })).data.data
  if (auth.isLoggedIn && !streak.value) streak.value = (await api.get('/me/stats').catch(() => ({ data: { streak: 0 } }))).data.streak ?? 0
  const intro: Step[] = words.value.flatMap((w) => [{ word: w, kind: 'intro' as Kind, repeat: 0 }, { word: w, kind: 'meaning' as Kind, repeat: 0 }])
  const again: Step[] = words.value.map((w) => ({ word: w, kind: (sentenceParts(w) ? 'gap' : 'type') as Kind, repeat: 1 }))
  queue.value = [...intro, ...again]
  pos.value = 0
  first.value = {}; missed.value = {}; done.value = {}; combo = 0; comboMax.value = 0
  loading.value = false
  enter()
}
onMounted(() => load())

/** Chuẩn bị bước mới: xoá trạng thái trả lời, bắt đầu bấm giờ, tự phát âm ở thẻ giới thiệu */
function enter() {
  picked.value = null
  typed.value = ''
  hint.value = false
  startedAt.value = performance.now()
  if (step.value?.kind === 'intro' && autoPlay.value) speak(step.value.word.word)
  if (step.value?.kind === 'type') nextTick(() => document.querySelector<HTMLInputElement>('.QpmAZW_typeInput')?.focus())
}

/** Câu ví dụ tách quanh từ đang học (để tô đậm hoặc khoét chỗ trống). null nếu câu không chứa từ. */
function sentenceParts(w: Word) {
  if (!w.example) return null
  const m = new RegExp(`\\b${w.word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\w*`, 'i').exec(w.example)
  if (!m) return null
  return { before: w.example.slice(0, m.index), hit: m[0], after: w.example.slice(m.index + m[0].length) }
}

/** 4 lựa chọn: đáp án đúng + 3 đáp án nhiễu lấy từ các từ khác (nghĩa hoặc từ tiếng Anh) */
const options = computed(() => {
  const s = step.value
  if (!s || s.kind === 'intro' || s.kind === 'type') return []
  const field = s.kind === 'meaning' ? 'meaning' : 'word'
  const right = s.word[field]
  const pool = [...new Set([...words.value, ...extra.value].map((w) => w[field]).filter((v) => v !== right))]
  return shuffle([right, ...shuffle(pool).slice(0, 3)])
})
const answer = computed(() => (step.value?.kind === 'meaning' ? word.value?.meaning : word.value?.word) ?? '')
const isRight = computed(() => picked.value !== null && picked.value.trim().toLowerCase() === answer.value.toLowerCase())
/** Sau khi trả lời chỉ giữ đáp án đã chọn (nếu sai) và đáp án đúng, như bản gốc */
const shownOptions = computed(() => (picked.value === null ? options.value : options.value.filter((o) => o === answer.value || o === picked.value)))

function choose(value: string) {
  const s = step.value
  if (!s || picked.value !== null) return
  picked.value = value
  answerMs.value = performance.now() - startedAt.value
  const ok = isRight.value
  if (s.repeat === 0) first.value[s.word.id] = { ok, ms: answerMs.value }
  if (ok) comboMax.value = Math.max(comboMax.value, ++combo)
  else {
    combo = 0
    missed.value[s.word.id] = true
    // sai thì gặp lại từ này ở cuối buổi (tối đa 2 lượt nhắc lại)
    if (s.repeat < 2) queue.value.push({ word: s.word, kind: 'pickword', repeat: s.repeat + 1 })
  }
  if (autoPlay.value) speak(s.word.word)
}
const comesBack = computed(() => !!step.value && queue.value.slice(pos.value + 1).some((q) => q.word.id === step.value!.word.id))

function next() {
  const s = step.value
  if (!s) return
  if (!comesBack.value && s.kind !== 'intro') {
    done.value[s.word.id] = true
    // hết các bước của từ: vấp lần nào thì coi như quên (về hộp 1), không vấp thì lên 1 hộp
    reviewWord(s.word, !missed.value[s.word.id])
  }
  pos.value++
  enter()
}

/** "Đã biết từ này": đánh dấu thuộc và bỏ mọi bước còn lại của từ */
function markKnown() {
  const w = word.value
  if (!w) return
  queue.value = [...queue.value.slice(0, pos.value), ...queue.value.slice(pos.value).filter((q) => q.word.id !== w.id)]
  done.value[w.id] = true
  saveWordStatus(w, 'known')
  enter()
}

function toggleAuto() {
  autoPlay.value = !autoPlay.value
  localStorage.setItem('vocab_autoplay', autoPlay.value ? '1' : '0')
}

function onKey(e: KeyboardEvent) {
  const s = step.value
  if (!s || (e.target as HTMLElement).tagName === 'INPUT') return
  if (e.key === ' ' || e.key === 'Enter') {
    e.preventDefault()
    if (s.kind === 'intro') return next()
    if (picked.value !== null) return next()
  }
  if (e.key.toLowerCase() === 'r') speak(s.word.word)
  const i = ['1', '2', '3', '4'].indexOf(e.key) >= 0 ? ['1', '2', '3', '4'].indexOf(e.key) : 'abcd'.indexOf(e.key.toLowerCase())
  if (i >= 0 && e.key.length === 1 && options.value[i] && picked.value === null) choose(options.value[i]!)
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))

// ---- hiển thị ----
const LABELS = ['A', 'B', 'C', 'D']
const KIND_LABEL: Record<Kind, string> = { intro: '', meaning: 'Chọn nghĩa', gap: 'Điền từ vào câu', type: 'Dịch sang tiếng Anh', pickword: 'Chọn từ tiếng Anh' }
const PROMPT: Record<Kind, string> = { intro: '', meaning: 'Chọn nghĩa đúng của từ', gap: 'Chọn từ điền vào chỗ trống', type: 'Gõ từ tiếng Anh có nghĩa này', pickword: 'Chọn từ tiếng Anh có nghĩa này' }
const hintText = computed(() => {
  const s = step.value
  if (!s) return ''
  if (picked.value !== null) return 'Đọc lại đáp án rồi thử nói thành tiếng.'
  return s.kind === 'intro' ? 'Đọc từ, rồi thử đặt một câu ngắn.' : s.kind === 'type' ? 'Nhập đáp án từ trí nhớ.' : 'Chọn đáp án đúng.'
})
const repeatInfo = computed(() => {
  const s = step.value
  if (!s || s.repeat === 0) return null
  // đếm theo từng từ như bản gốc: lần nhắc thứ mấy / tổng số lần nhắc của từ này
  const mine = queue.value.filter((q) => q.repeat > 0 && q.word.id === s.word.id)
  return `${mine.indexOf(s) + 1}/${mine.length}`
})
const topicChip = (w: Word) => [w.topic?.name, w.band ? `${w.band}+` : null].filter(Boolean).join(' · ')
const typeHint = computed(() => (word.value ? word.value.word.replace(/\B\w/g, '_') : ''))

// ---- màn hoàn thành ----
const firstOk = computed(() => Object.values(first.value).filter((r) => r.ok).length)
const passed = computed(() => words.value.filter((w) => !missed.value[w.id]).length)
const missedWords = computed(() => words.value.filter((w) => missed.value[w.id]))
const tiles = computed(() => words.value.map((w) => { const r = first.value[w.id]; return !r || !r.ok ? 'miss' : r.ms < 2500 ? 'fast' : 'ok' }))
const count = (k: string) => tiles.value.filter((t) => t === k).length
const avgSec = computed(() => { const v = Object.values(first.value); return v.length ? (v.reduce((s, r) => s + r.ms, 0) / v.length / 1000).toFixed(1) : '0' })
const today = new Date().toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric' })
</script>

<template>
  <LearnTabs />
  <div class="wiCtla_container" data-study-session="true">
    <div class="wiCtla_panelRoot">
      <!-- ===== Hoàn thành phiên ===== -->
      <div v-if="finished" class="wiCtla_finished">
        <section class="wiCtla_finishedCard animate-slide-up" aria-labelledby="study-finished-title">
          <div class="wiCtla_finishedHero">
            <div class="wiCtla_arrival">
              <span class="T0HsBW_art" style="background-image: url('/journey/hoi-an.svg')" />
              <span class="T0HsBW_place"><TmIcon :d="I.map" :size="14" /> Phố cổ Hội An</span>
              <strong>Đã đến nơi <TmIcon :d="I.check" /></strong>
            </div>
            <h2 id="study-finished-title">Hoàn thành phiên học!</h2>
            <p><strong>{{ firstOk }}/{{ words.length }} từ</strong> đúng ở lượt trả lời đầu.</p>
            <p>{{ passed }}/{{ words.length }} từ đạt yêu cầu.<template v-if="missedWords.length"> {{ missedWords.length }} từ sẽ quay lại ở phiên ôn sau.</template></p>
            <p v-if="!auth.isLoggedIn">Bạn chưa đăng nhập nên kết quả chưa được lưu.</p>
          </div>
          <div class="wiCtla_finishedStats">
            <div class="wiCtla_finishedStat"><strong>{{ words.length }}</strong><span>Từ đã gặp</span></div>
            <div class="wiCtla_finishedStat" data-kind="streak"><strong>{{ streak }}</strong><span>Chuỗi ngày</span></div>
          </div>
          <section v-if="missedWords.length" class="wiCtla_missedList" aria-labelledby="study-missed-title">
            <div class="wiCtla_missedHeader">
              <h3 id="study-missed-title">Từ từng trả lời sai ({{ missedWords.length }})</h3>
              <button type="button" class="wiCtla_rescueBtn" @click="load(missedWords)"><TmIcon :d="I.zap" />Ôn lại {{ missedWords.length }} từ</button>
            </div>
            <ul><li v-for="w in missedWords" :key="w.id"><strong>{{ w.word }}</strong><span>{{ w.meaning }}</span></li></ul>
          </section>
          <aside class="T0HsBW_note" aria-label="Góc Việt Nam · Phố cổ Hội An">
            <div class="T0HsBW_print" style="background-image: url('/journey/hoi-an.svg')" />
            <div>
              <small>Góc Việt Nam · Phố cổ Hội An</small>
              <p><b lang="en">silk lantern</b> · đèn lồng lụa</p>
              <p>Ở Hội An, bạn có thể tự chọn dáng đèn và vải lụa khi học làm đèn lồng.</p>
            </div>
          </aside>
          <div class="wiCtla_finishedPrimary">
            <button type="button" class="wiCtla_ghostBtn" @click="load()"><span class="wiCtla_ctaTitle">Học thêm {{ words.length }} từ</span><TmIcon :d="I.arrowRight" /></button>
            <button type="button" class="wiCtla_ghostBtn" @click="router.push('/hoc')"><span class="wiCtla_ctaTitle">Về tổng quan từ vựng</span><TmIcon :d="I.arrowRight" /></button>
          </div>
          <details class="wiCtla_resultDetails">
            <summary class="wiCtla_moreTitle">Chi tiết lượt trả lời</summary>
            <section class="UZo1Xa_wrap" aria-labelledby="vocab-memory-map-title">
              <div class="UZo1Xa_poster">
                <div class="UZo1Xa_posterHead">
                  <div><span class="UZo1Xa_brandTag">TOEIC PRACTICE</span><h3 id="vocab-memory-map-title" class="UZo1Xa_posterTitle">Kết quả lượt trả lời đầu</h3></div>
                </div>
                <div class="UZo1Xa_grid" role="img" :aria-label="`${count('fast')} phản xạ nhanh, ${count('ok')} đúng, ${count('miss')} cần ôn lại`">
                  <span v-for="(t, i) in tiles" :key="i" class="UZo1Xa_tile" :data-status="t" :title="`Từ ${i + 1}`" />
                </div>
                <div class="UZo1Xa_legend">
                  <span class="UZo1Xa_legendItem"><i class="UZo1Xa_dot" data-status="fast" /> Nhanh ({{ count('fast') }})</span>
                  <span class="UZo1Xa_legendItem"><i class="UZo1Xa_dot" data-status="ok" /> Đúng ({{ count('ok') }})</span>
                  <span class="UZo1Xa_legendItem"><i class="UZo1Xa_dot" data-status="miss" /> Vấp ({{ count('miss') }})</span>
                </div>
                <div class="UZo1Xa_metrics">
                  <div class="UZo1Xa_metric"><TmIcon :d="I.check" /><strong>{{ Math.round((100 * firstOk) / words.length) }}%</strong><span>Đúng ở lượt đầu</span></div>
                  <div class="UZo1Xa_metric"><TmIcon :d="I.clock" /><strong>{{ avgSec }}s</strong><span>TB / từ</span></div>
                  <div class="UZo1Xa_metric"><TmIcon :d="I.zap" /><strong>{{ comboMax }}</strong><span>Combo max</span></div>
                  <div class="UZo1Xa_metric"><TmIcon :d="I.flame" /><strong>{{ streak }}</strong><span>Chuỗi ngày</span></div>
                </div>
                <div class="UZo1Xa_posterFoot"><span>{{ today }}</span><span>TOEIC Practice</span></div>
              </div>
            </section>
          </details>
        </section>
      </div>

      <!-- ===== Đang học ===== -->
      <div v-else-if="word && step" class="wiCtla_session">
        <div class="wiCtla_sessionBar">
          <button type="button" class="wiCtla_exitBtn" aria-label="Thoát phiên học" @click="router.push('/hoc')"><TmIcon :d="I.x" :size="18" /></button>
          <div class="wiCtla_sessionInfo">
            <span class="wiCtla_progressCounter">Đã xong <strong>{{ doneCount }}/{{ words.length }}</strong> từ</span>
            <span class="wiCtla_sessionChips"><span><strong>{{ reviewCount }}</strong> cần ôn</span><span class="wiCtla_dot" /><span><strong>{{ words.length - reviewCount }}</strong> từ mới</span></span>
          </div>
          <button type="button" class="wiCtla_autoPlayBtn" :class="{ wiCtla_autoPlayActive: autoPlay }" aria-label="Tự động phát âm" :aria-pressed="autoPlay" @click="toggleAuto">
            <TmIcon :d="I.volume" /><span class="wiCtla_autoPlayText">Tự phát âm <strong>{{ autoPlay ? 'Bật' : 'Tắt' }}</strong></span>
          </button>
        </div>
        <div class="wiCtla_sessionTrack" role="progressbar" aria-valuemin="0" :aria-valuemax="words.length" :aria-valuenow="doneCount" aria-label="Tiến độ phiên học">
          <div class="wiCtla_sessionFill" :style="{ width: `${(100 * doneCount) / words.length}%` }" />
          <span class="wiCtla_train" aria-hidden="true" :style="{ left: `${(100 * doneCount) / words.length}%` }"><TmIcon :d="I.train" /></span>
        </div>

        <div class="wiCtla_main">
          <div class="QpmAZW_container">
            <div class="lGcCRq_hint" role="status"><LogoMark :size="30" /><span>{{ hintText }}</span></div>
            <div class="QpmAZW_cardStage">
              <div class="QpmAZW_deckLayer2" />
              <div class="QpmAZW_deckLayer1" />
              <section :key="pos" class="QpmAZW_card" :data-transition="step.kind === 'intro' ? 'deal' : 'flip'" aria-live="polite">
                <div class="QpmAZW_cardGlare" />
                <div class="QpmAZW_destination">
                  <span class="T0HsBW_art" style="background-image: url('/journey/hoi-an.svg')" />
                  <span class="T0HsBW_place"><TmIcon :d="I.map" :size="14" /> Phố cổ Hội An</span>
                </div>
                <div class="QpmAZW_chips">
                  <span v-if="repeatInfo" class="QpmAZW_chip QpmAZW_chipNew"><TmIcon :d="I.undo" :size="12" /> Nhắc lại {{ repeatInfo }}</span>
                  <span v-else-if="word.status === 'learning'" class="QpmAZW_chip QpmAZW_chipNew"><TmIcon :d="I.rotate" :size="12" /> Cần ôn</span>
                  <span v-else class="QpmAZW_chip QpmAZW_chipNew"><TmIcon :d="I.sparkle" :size="12" /> Từ mới</span>
                  <span v-if="topicChip(word)" class="QpmAZW_chip">{{ topicChip(word) }}</span>
                  <template v-if="picked === null">
                    <span v-if="step.kind !== 'intro'" class="QpmAZW_chip QpmAZW_chipKind">{{ KIND_LABEL[step.kind] }}</span>
                    <button type="button" class="QpmAZW_knownBtn" title="Không hỏi lại từ này" @click="markKnown"><TmIcon :d="I.check" :size="12" /> Đã biết từ này</button>
                  </template>
                </div>

                <!-- Thẻ giới thiệu từ -->
                <template v-if="step.kind === 'intro'">
                  <div class="QpmAZW_introTop">
                    <div class="QpmAZW_wordBlock">
                      <h1 class="QpmAZW_word">{{ word.word }}</h1>
                      <p class="QpmAZW_ipa"><span v-if="word.pos" class="QpmAZW_pos">{{ word.pos }}</span>{{ word.ipa }}</p>
                    </div>
                    <button type="button" class="QpmAZW_audioBtn QpmAZW_audioBtnLarge" aria-label="Nghe phát âm (phím R)" title="Nghe (phím R)" @click="speak(word.word)"><TmIcon :d="I.volume" :size="22" /></button>
                  </div>
                  <p class="QpmAZW_meaningLarge">{{ word.meaning }}</p>
                  <ul v-if="word.example" class="QpmAZW_examples">
                    <li class="QpmAZW_example">
                      <button type="button" class="QpmAZW_exampleAudio" aria-label="Nghe câu ví dụ" @click="speak(word.example)"><svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3" /></svg></button>
                      <span v-if="sentenceParts(word)">{{ sentenceParts(word)!.before }}<mark class="QpmAZW_mark">{{ sentenceParts(word)!.hit }}</mark>{{ sentenceParts(word)!.after }}</span>
                      <span v-else>{{ word.example }}</span>
                    </li>
                  </ul>
                  <div class="QpmAZW_actionBar">
                    <button type="button" class="QpmAZW_primaryBtn" @click="next">Bắt đầu kiểm tra <TmIcon :d="I.arrowRight" /><kbd class="QpmAZW_kbd">Space</kbd></button>
                  </div>
                </template>

                <!-- Các dạng kiểm tra -->
                <template v-else>
                  <template v-if="picked === null">
                    <p class="QpmAZW_prompt">{{ PROMPT[step.kind] }}</p>
                    <div v-if="step.kind === 'meaning'" class="QpmAZW_questionWord">
                      <div class="QpmAZW_wordBlock">
                        <h1 class="QpmAZW_word">{{ word.word }}</h1>
                        <p class="QpmAZW_ipa"><span v-if="word.pos" class="QpmAZW_pos">{{ word.pos }}</span>{{ word.ipa }}</p>
                      </div>
                      <button type="button" class="QpmAZW_audioBtn" aria-label="Nghe phát âm (phím R)" @click="speak(word.word)"><TmIcon :d="I.volume" :size="20" /></button>
                    </div>
                    <p v-else-if="step.kind === 'gap'" class="QpmAZW_sentence">{{ sentenceParts(word)!.before }}<span class="QpmAZW_gap" aria-label="chỗ trống">_____</span>{{ sentenceParts(word)!.after }}</p>
                    <p v-else class="QpmAZW_meaningLarge">{{ word.meaning }} <span v-if="word.pos" class="QpmAZW_pos">{{ word.pos }}</span></p>
                  </template>
                  <template v-else>
                    <div class="QpmAZW_verdict" :data-tone="isRight ? 'right' : 'wrong'" role="status">
                      <TmIcon :d="isRight ? I.check : I.x" />
                      <strong>{{ isRight ? 'Chính xác!' : 'Chưa đúng' }}</strong>
                      <span class="QpmAZW_verdictBadges">
                        <span v-if="isRight && answerMs < 2500" class="QpmAZW_speedTag" data-speed="blitz"><TmIcon :d="I.zap" :size="12" />Trả lời nhanh · {{ (answerMs / 1000).toFixed(1) }}s</span>
                        <span class="QpmAZW_ratingTag">{{ isRight ? 'Tốt' : 'Cần học lại' }}</span>
                      </span>
                    </div>
                    <p v-if="comesBack" class="QpmAZW_returnHint"><TmIcon :d="I.calendar" :size="14" /> Lát nữa gặp lại trong buổi này</p>
                    <p v-if="step.kind === 'gap'" class="QpmAZW_sentence">{{ sentenceParts(word)!.before }}<span class="QpmAZW_filled">{{ sentenceParts(word)!.hit }}</span>{{ sentenceParts(word)!.after }}</p>
                    <p v-if="step.kind === 'type' && !isRight" class="QpmAZW_yourAnswer">Bạn gõ: <s>{{ picked || '(bỏ qua)' }}</s></p>
                  </template>

                  <!-- Gõ từ -->
                  <template v-if="step.kind === 'type' && picked === null">
                    <form class="QpmAZW_typeForm" @submit.prevent="typed.trim() && choose(typed)">
                      <input v-model="typed" class="QpmAZW_typeInput" :placeholder="hint ? typeHint : 'Gõ từ tiếng Anh…'" aria-label="Đáp án tiếng Anh" autocapitalize="none" autocomplete="off" spellcheck="false" lang="en" />
                      <button type="submit" class="QpmAZW_primaryBtn" :disabled="!typed.trim()">Kiểm tra</button>
                    </form>
                    <div class="QpmAZW_skipRow">
                      <button type="button" class="QpmAZW_skipBtn" @click="hint = true">Gợi ý</button>
                      <button type="button" class="QpmAZW_skipBtn" @click="step.kind = 'pickword'; enter()">Chọn đáp án</button>
                      <button type="button" class="QpmAZW_skipBtn" @click="choose('')">Chưa nhớ</button>
                    </div>
                  </template>

                  <!-- Trắc nghiệm -->
                  <ul v-else-if="step.kind !== 'type'" class="QpmAZW_options" role="list">
                    <li v-for="o in shownOptions" :key="o">
                      <button type="button" class="QpmAZW_option" :data-state="picked === null ? undefined : o === answer ? 'correct' : 'wrong'" :disabled="picked !== null" @click="choose(o)">
                        <span class="QpmAZW_optionKey">
                          <template v-if="picked === null">{{ LABELS[options.indexOf(o)] }}</template>
                          <TmIcon v-else :d="o === answer ? I.check : I.x" />
                        </span>
                        <span class="QpmAZW_optionText">{{ o }}</span>
                      </button>
                    </li>
                  </ul>
                  <button v-if="picked === null && step.kind !== 'type'" type="button" class="QpmAZW_skipBtn" @click="choose('')">Chưa biết</button>

                  <!-- Chi tiết sau khi trả lời -->
                  <div v-if="picked !== null" class="QpmAZW_details">
                    <div class="QpmAZW_detailsHead">
                      <div>
                        <span class="QpmAZW_detailsWord">{{ word.word }}</span>
                        <span class="QpmAZW_detailsIpa">{{ [word.pos, word.ipa].filter(Boolean).join(' · ') }}</span>
                      </div>
                      <button type="button" class="QpmAZW_audioBtn" aria-label="Nghe phát âm (phím R)" @click="speak(word.word)"><TmIcon :d="I.volume" :size="20" /></button>
                    </div>
                    <p class="QpmAZW_meaning">{{ word.meaning }}</p>
                    <button type="button" class="QpmAZW_primaryBtn" @click="next">Tiếp tục <TmIcon :d="I.arrowRight" /><kbd class="QpmAZW_kbd">Space</kbd></button>
                    <ul v-if="word.example" class="QpmAZW_examples">
                      <li class="QpmAZW_example">
                        <button type="button" class="QpmAZW_exampleAudio" aria-label="Nghe câu ví dụ" @click="speak(word.example)"><svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3" /></svg></button>
                        <span v-if="sentenceParts(word)">{{ sentenceParts(word)!.before }}<mark class="QpmAZW_mark">{{ sentenceParts(word)!.hit }}</mark>{{ sentenceParts(word)!.after }}</span>
                        <span v-else>{{ word.example }}</span>
                      </li>
                    </ul>
                  </div>
                </template>
              </section>
            </div>
          </div>
        </div>
      </div>

      <div v-else-if="!loading" class="wiCtla_finished">
        <section class="wiCtla_finishedCard">
          <div class="wiCtla_finishedHero">
            <h2>Bạn đã học hết kho từ! 🎉</h2>
            <p>Không còn từ mới hay từ cần ôn trong chủ đề này.</p>
          </div>
          <div class="wiCtla_finishedPrimary">
            <button type="button" class="wiCtla_ghostBtn" @click="router.push('/hoc/tra-tu')"><span class="wiCtla_ctaTitle">Mở thư viện từ</span><TmIcon :d="I.arrowRight" /></button>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>
