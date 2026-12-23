<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router'
import { api, errorMessage } from '@/api/client'
import type { Attempt, Question, QuestionGroup } from '@/api/types'
import TmAudio from '@/components/tm/TmAudio.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { partInfo } from '@/lib/places'
import { I } from '@/lib/tmIcons'

/**
 * Phòng thi (markup gốc h1dReq_*):
 * - Gọi API bắt đầu lượt làm (hoặc làm tiếp lượt cũ chưa nộp).
 * - Đồng hồ đếm ngược theo deadline của server (không tin đồng hồ máy người dùng).
 * - Đáp án lưu tạm vào localStorage để tải lại trang không mất bài.
 * - Mỗi màn là 1 câu lẻ hoặc cả nhóm câu dùng chung đoạn văn / audio (như bản gốc "Câu 147–148").
 * - Hết giờ tự nộp. Nộp tay thì hiện hộp xác nhận (dLTK2q_*) báo số câu bỏ trống.
 */
const route = useRoute()
const router = useRouter()

const attempt = ref<Attempt | null>(null)
const questions = ref<Question[]>([])
const answers = ref<Record<number, string>>({})
const flagged = ref<Set<number>>(new Set())
/** Đáp án tự gạch loại trừ (chuột phải hoặc nút "Loại"), dạng "idCâu-nhãn" */
const eliminated = ref<Set<string>>(new Set())
const screen = ref(0)
const remaining = ref(0) // giây còn lại
const loading = ref(true)
const error = ref<string | null>(null)
const submitting = ref(false)
const confirmOpen = ref(false)
const navTab = ref<'all' | 'lc' | 'rc'>('all')
let clockOffset = 0 // chênh lệch giữa đồng hồ server và máy người dùng
let timer: number | undefined

const storageKey = computed(() => `attempt_${attempt.value?.id}_answers`)
const answeredCount = computed(() => Object.keys(answers.value).length)

/** Mỗi màn: 1 câu lẻ hoặc cả nhóm câu cùng group; n = số thứ tự câu trong đề (từ 1) */
const screens = computed(() => {
  const out: { group: QuestionGroup | null; items: { q: Question; n: number }[] }[] = []
  questions.value.forEach((q, i) => {
    const last = out[out.length - 1]
    if (q.group && last?.group?.id === q.group.id) last.items.push({ q, n: i + 1 })
    else out.push({ group: q.group ?? null, items: [{ q, n: i + 1 }] })
  })
  return out
})
const screenOf = (qid: number) => screens.value.findIndex((s) => s.items.some(({ q }) => q.id === qid))
const current = computed(() => screens.value[screen.value])
const first = computed(() => current.value?.items[0])
const range = computed(() => {
  const items = current.value?.items ?? []
  return items.length > 1 ? `${items[0]!.n}–${items[items.length - 1]!.n}` : `${items[0]?.n ?? ''}`
})
const audio = computed(() => current.value?.group?.audio_url ?? first.value?.q.audio_url ?? null)
const image = computed(() => current.value?.group?.image_url ?? first.value?.q.image_url ?? null)
const passages = computed(() => (current.value?.group?.passage ?? '').split(/\n-{3,}\n/).filter(Boolean))
const isListening = computed(() => (first.value?.q.part ?? 5) <= 4)

/** Phiếu câu hỏi chia theo Part, lọc theo tab Nghe / Đọc */
const sheet = computed(() => {
  const out: { part: number; items: { q: Question; n: number }[] }[] = []
  questions.value.forEach((q, i) => {
    if (navTab.value === 'lc' && q.part > 4) return
    if (navTab.value === 'rc' && q.part <= 4) return
    if (out[out.length - 1]?.part !== q.part) out.push({ part: q.part, items: [] })
    out[out.length - 1]!.items.push({ q, n: i + 1 })
  })
  return out
})
const lcCount = computed(() => questions.value.filter((q) => q.part <= 4).length)
const unanswered = computed(() => questions.value.map((q, i) => ({ q, n: i + 1 })).filter(({ q }) => !answers.value[q.id]))

onMounted(async () => {
  try {
    const { data } = await api.post(`/tests/${route.params.slug}/attempts`, { section: route.query.section || 'full' })
    attempt.value = data.attempt
    questions.value = data.questions
    clockOffset = new Date(data.server_time).getTime() - Date.now()
    answers.value = JSON.parse(localStorage.getItem(storageKey.value) ?? '{}')
    tick()
    timer = window.setInterval(tick, 1000)
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
})
onBeforeUnmount(() => window.clearInterval(timer))

// lưu tạm mỗi khi chọn đáp án
const savedAt = ref<string | null>(null)
watch(answers, (v) => {
  localStorage.setItem(storageKey.value, JSON.stringify(v))
  savedAt.value = new Date().toLocaleTimeString('vi-VN')
}, { deep: true })

// cảnh báo khi rời trang lúc chưa nộp
onBeforeRouteLeave(() => {
  if (attempt.value && !attempt.value.submitted_at && !submitting.value) {
    return window.confirm('Bạn chưa nộp bài. Rời phòng thi? (Đáp án đã chọn vẫn được lưu tạm)')
  }
})

function tick() {
  if (!attempt.value) return
  const now = Date.now() + clockOffset
  remaining.value = Math.max(0, Math.round((new Date(attempt.value.deadline_at).getTime() - now) / 1000))
  if (remaining.value === 0) submit()
}
const clock = computed(() => {
  const h = Math.floor(remaining.value / 3600)
  const m = Math.floor((remaining.value % 3600) / 60)
  const s = remaining.value % 60
  return [h, m, s].map((x) => String(x).padStart(2, '0')).join(':')
})

function choose(q: Question, label: string) {
  answers.value[q.id] = label
  eliminated.value.delete(`${q.id}-${label}`)
}
function toggleEliminate(q: Question, label: string) {
  const k = `${q.id}-${label}`
  if (eliminated.value.has(k)) eliminated.value.delete(k)
  else {
    eliminated.value.add(k)
    if (answers.value[q.id] === label) delete answers.value[q.id]
  }
}
function toggleFlag(q: Question) {
  flagged.value.has(q.id) ? flagged.value.delete(q.id) : flagged.value.add(q.id)
}
function go(i: number) {
  if (i < 0 || i >= screens.value.length) return
  screen.value = i
  window.scrollTo({ top: 0 })
}

async function submit() {
  if (submitting.value || !attempt.value) return
  confirmOpen.value = false
  submitting.value = true
  window.clearInterval(timer)
  try {
    await api.post(`/attempts/${attempt.value.id}/submit`, { answers: answers.value })
    localStorage.removeItem(storageKey.value)
    router.replace(`/ket-qua/${attempt.value.id}`)
  } catch (e) {
    error.value = errorMessage(e)
    submitting.value = false
  }
}

/** Câu đang "nhắm" của phím tắt: câu đầu tiên chưa làm trong màn, nếu làm hết thì câu cuối */
const keyTarget = computed(() => current.value?.items.find(({ q }) => !answers.value[q.id])?.q ?? current.value?.items[current.value.items.length - 1]?.q)
// phím tắt: A-D chọn, mũi tên chuyển màn, F đánh dấu
function onKey(e: KeyboardEvent) {
  if (confirmOpen.value || ['INPUT', 'TEXTAREA', 'SELECT'].includes((e.target as HTMLElement).tagName)) return
  const k = e.key.toUpperCase()
  const q = keyTarget.value
  if (q && ['A', 'B', 'C', 'D'].includes(k) && q.choices.some((c) => c.label === k)) choose(q, k)
  else if (k === 'F' && q) toggleFlag(q)
  else if (e.key === 'ArrowRight') go(screen.value + 1)
  else if (e.key === 'ArrowLeft') go(screen.value - 1)
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))

const optClass = (q: Question, label: string) => ({
  h1dReq_selected: answers.value[q.id] === label,
  h1dReq_eliminated: eliminated.value.has(`${q.id}-${label}`),
})
/** Part 1, 2 không in chữ đáp án trong đề thật: chỉ có (A)–(D) */
const quietTitle = (q: Question) => (q.part === 1 ? 'Look at the photograph and choose the statement that best describes what you see.' : 'Listen to the question and choose the best response.')
</script>

<template>
  <div class="h1dReq_container">
    <div v-if="loading" class="h1dReq_loading">Đang mở phòng thi...<span class="h1dReq_loadingSub">Đang lấy đề và đồng hồ từ máy chủ</span></div>
    <div v-else-if="error && !attempt" class="h1dReq_errorState">
      <p class="h1dReq_errorText">{{ error }}</p>
      <RouterLink class="h1dReq_primaryBtn" :to="`/de-thi/${route.params.slug}`">Quay lại</RouterLink>
    </div>

    <template v-else-if="attempt && current">
      <header class="h1dReq_topBar">
        <div class="h1dReq_barLeft">
          <RouterLink class="h1dReq_quitLink" :to="`/de-thi/${route.params.slug}`"><TmIcon :d="I.x" :size="14" />Thoát</RouterLink>
          <div class="h1dReq_testTitle">{{ attempt.test?.title }} <span class="h1dReq_modeTag">({{ questions.length }} câu · {{ attempt.test?.duration_minutes }} phút)</span></div>
        </div>
        <div class="h1dReq_timerGroup">
          <TmIcon :d="I.clock" />
          <span class="h1dReq_timerText" :class="{ h1dReq_timerWarning: remaining <= 300 && remaining > 60, h1dReq_timerDanger: remaining <= 60 }" title="Thời gian còn lại">{{ clock }}</span>
        </div>
        <div class="h1dReq_barRight">
          <div v-if="savedAt" class="h1dReq_autoSaveBadge" :title="`Đã tự động lưu bài làm lúc ${savedAt}`"><TmIcon :d="I.checkCircle" /><span class="h1dReq_autoSaveText">Đã lưu tự động</span></div>
          <span class="h1dReq_progressBadge"><span class="h1dReq_progressLabel">Đã làm </span><strong>{{ answeredCount }}</strong> / {{ questions.length }}</span>
          <button type="button" class="h1dReq_submitExamBtn" :disabled="submitting" @click="confirmOpen = true">{{ submitting ? 'Đang nộp…' : 'Nộp bài' }} <TmIcon :d="I.flag" /></button>
        </div>
        <div class="h1dReq_progressTrack" aria-hidden="true"><i :style="{ width: `${(100 * answeredCount) / questions.length}%` }" /></div>
      </header>
      <p v-if="error" class="h1dReq_offlineNoticeBar">Nộp bài lỗi: {{ error }}. Đáp án vẫn được lưu tạm, thử nộp lại.</p>

      <div class="h1dReq_examLayout">
        <section class="h1dReq_questionArea" :class="{ h1dReq_readingSplit: passages.length }">
          <div class="h1dReq_questionMeta">
            <div class="h1dReq_metaLeft">
              <span class="h1dReq_partBadge" :data-skill="isListening ? 'lc' : 'rc'">Part {{ first!.q.part }}: {{ partInfo(first!.q.part).name }}</span>
              <strong class="h1dReq_qNumber">Câu {{ range }}</strong>
            </div>
            <button v-if="current.items.length === 1" type="button" class="h1dReq_flagBtn h1dReq_flagBtnMain" :class="{ h1dReq_flagged: flagged.has(first!.q.id) }" @click="toggleFlag(first!.q)">
              <TmIcon :d="I.flag" /><span class="h1dReq_flagLabel">{{ flagged.has(first!.q.id) ? 'Đã đánh dấu' : 'Đánh dấu xem lại' }}</span>
            </button>
          </div>

          <TmAudio v-if="audio" :key="audio" :src="audio" :title="`Bài nghe câu ${range}`" hotkeys />
          <div v-if="image" class="h1dReq_imageWrapper"><img :src="image" :alt="`Ảnh câu ${range}`" class="h1dReq_questionImage" /></div>

          <!-- Câu lẻ -->
          <div v-if="current.items.length === 1" :data-exam-q="first!.n">
            <div class="h1dReq_questionTitle" :class="{ h1dReq_questionTitleQuiet: !first!.q.stem }"><span>{{ first!.q.stem ?? quietTitle(first!.q) }}</span></div>
            <div class="h1dReq_optionsList" :class="{ h1dReq_optionsGrid: first!.q.part <= 2 }">
              <div v-for="c in first!.q.choices" :key="c.label" class="h1dReq_optionRow">
                <button type="button" class="h1dReq_optionItem" :class="optClass(first!.q, c.label)" :aria-pressed="answers[first!.q.id] === c.label" title="Chuột phải để gạch bỏ đáp án loại trừ" @click="choose(first!.q, c.label)" @contextmenu.prevent="toggleEliminate(first!.q, c.label)">
                  <span class="h1dReq_optionLetter Z6gZxG_letter">{{ c.label }}</span>
                  <span v-if="c.text" class="h1dReq_optionText">{{ c.text }}</span>
                </button>
                <button type="button" class="h1dReq_eliminateBtn" :class="{ h1dReq_eliminateBtnOn: eliminated.has(`${first!.q.id}-${c.label}`) }" :aria-label="`Gạch loại trừ đáp án ${c.label}`" @click="toggleEliminate(first!.q, c.label)">Loại</button>
              </div>
            </div>
          </div>

          <!-- Nhóm câu: đoạn văn bên trái (nếu có), câu hỏi bên phải -->
          <div v-else :class="passages.length ? 'h1dReq_readingColumns' : ''">
            <div v-if="passages.length" class="h1dReq_passageWrap">
              <div v-for="(p, i) in passages" :key="i" class="h1dReq_passageBox"><p v-for="(line, li) in p.split(/\n+/)" :key="li">{{ line }}</p></div>
            </div>
            <div class="h1dReq_groupedStack">
              <div v-for="{ q, n } in current.items" :key="q.id" :data-exam-q="n" class="h1dReq_groupedQuestion">
                <div class="h1dReq_groupedHead">
                  <strong class="h1dReq_qNumber">Câu {{ n }}</strong>
                  <button type="button" class="h1dReq_flagBtn" :class="{ h1dReq_flagged: flagged.has(q.id) }" @click="toggleFlag(q)"><TmIcon :d="I.flag" /> {{ flagged.has(q.id) ? 'Đã đánh dấu' : 'Đánh dấu' }}</button>
                </div>
                <div v-if="q.stem" class="h1dReq_questionTitle"><span>{{ q.stem }}</span></div>
                <div class="h1dReq_optionsList">
                  <div v-for="c in q.choices" :key="c.label" class="h1dReq_optionRow">
                    <button type="button" class="h1dReq_optionItem" :class="optClass(q, c.label)" :aria-pressed="answers[q.id] === c.label" @click="choose(q, c.label)" @contextmenu.prevent="toggleEliminate(q, c.label)">
                      <span class="h1dReq_optionLetter Z6gZxG_letter">{{ c.label }}</span>
                      <span v-if="c.text" class="h1dReq_optionText">{{ c.text }}</span>
                    </button>
                    <button type="button" class="h1dReq_eliminateBtn" :class="{ h1dReq_eliminateBtnOn: eliminated.has(`${q.id}-${c.label}`) }" :aria-label="`Gạch loại trừ đáp án ${c.label}`" @click="toggleEliminate(q, c.label)">Loại</button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="h1dReq_navActionRow">
            <button type="button" class="h1dReq_navBtn" :disabled="screen === 0" @click="go(screen - 1)"><TmIcon :d="I.arrowLeft" /> Câu trước</button>
            <span class="h1dReq_keyHint" aria-hidden="true"><kbd>A</kbd>–<kbd>D</kbd> chọn · Chuột phải gạch loại trừ · <kbd>←</kbd> <kbd>→</kbd> chuyển câu · <kbd>F</kbd> đánh dấu</span>
            <span class="h1dReq_navCount">{{ range }} / {{ questions.length }}</span>
            <button v-if="screen < screens.length - 1" type="button" class="h1dReq_navBtn h1dReq_navBtnPrimary" @click="go(screen + 1)">Câu sau <TmIcon :d="I.arrowRight" /></button>
            <button v-else type="button" class="h1dReq_navBtn h1dReq_navBtnPrimary" @click="confirmOpen = true">Nộp bài <TmIcon :d="I.flag" /></button>
          </div>
        </section>

        <aside class="h1dReq_navigatorCard" aria-label="Bảng câu hỏi">
          <div class="h1dReq_paletteHeader"><strong>Bảng câu hỏi</strong><span>{{ answeredCount }} / {{ questions.length }} đã làm</span></div>
          <div v-if="lcCount && lcCount < questions.length" class="h1dReq_navTabs">
            <button type="button" class="h1dReq_navTabBtn" :class="{ h1dReq_activeTab: navTab === 'all' }" @click="navTab = 'all'">Tất cả ({{ questions.length }})</button>
            <button type="button" class="h1dReq_navTabBtn" :class="{ h1dReq_activeTab: navTab === 'lc' }" @click="navTab = 'lc'">Nghe (1-{{ lcCount }})</button>
            <button type="button" class="h1dReq_navTabBtn" :class="{ h1dReq_activeTab: navTab === 'rc' }" @click="navTab = 'rc'">Đọc ({{ lcCount + 1 }}-{{ questions.length }})</button>
          </div>
          <div class="h1dReq_legendRow">
            <div class="h1dReq_legendItem"><span class="h1dReq_legendDot h1dReq_legendAnswered" /><span>Đã làm</span></div>
            <div class="h1dReq_legendItem"><span class="h1dReq_legendDot" /><span>Chưa làm</span></div>
            <div class="h1dReq_legendItem"><span class="h1dReq_legendDot h1dReq_legendFlag" /><span>Cờ</span></div>
          </div>
          <div class="h1dReq_questionsGrid">
            <template v-for="g in sheet" :key="g.part">
              <div class="h1dReq_paletteGroup">Part {{ g.part }}: {{ partInfo(g.part).name }}</div>
              <button
                v-for="{ q, n } in g.items" :key="q.id" type="button" class="h1dReq_paletteBtn"
                :class="{ h1dReq_answered: answers[q.id], h1dReq_current: screenOf(q.id) === screen, h1dReq_flagged: flagged.has(q.id) }" @click="go(screenOf(q.id))"
              >{{ n }}</button>
            </template>
          </div>
        </aside>
      </div>

      <!-- Hộp xác nhận nộp bài -->
      <div v-if="confirmOpen" class="dLTK2q_overlay" role="dialog" aria-modal="true" aria-labelledby="confirmDialogTitle" @click.self="confirmOpen = false">
        <div class="dLTK2q_card animate-slide-up">
          <div class="dLTK2q_iconWrap" :data-danger="unanswered.length > 0 ? 'false' : undefined"><TmIcon :d="I.alertCircle" :size="22" /></div>
          <h3 id="confirmDialogTitle" class="dLTK2q_title">Nộp bài?</h3>
          <p class="dLTK2q_message">
            Bạn đã làm {{ answeredCount }}/{{ questions.length }} câu.<template v-if="unanswered.length"> {{ unanswered.length }} câu bỏ trống tính là sai.</template> Nộp xong không thể sửa.
          </p>
          <div v-if="unanswered.length" class="h1dReq_confirmLists">
            <button type="button" class="h1dReq_checkJump" @click="confirmOpen = false; go(screenOf(unanswered[0]!.q.id))">
              <span>Bỏ trống <b>{{ unanswered.length }}</b></span><span>Đến câu {{ unanswered[0]!.n }} <TmIcon :d="I.arrowRight" /></span>
            </button>
          </div>
          <div class="dLTK2q_actionRow">
            <button type="button" class="dLTK2q_cancelBtn" @click="confirmOpen = false">Ở lại</button>
            <button type="button" class="dLTK2q_confirmBtn" @click="submit">Nộp bài</button>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>
