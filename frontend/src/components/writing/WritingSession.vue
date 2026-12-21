<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { api, errorMessage } from '@/api/client'
import type { WritingChecks, WritingSample, WritingSubmission, WritingTask } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import WritingFeedback from '@/components/writing/WritingFeedback.vue'
import { useAsync } from '@/composables/useAsync'
import { I } from '@/lib/tmIcons'
import { WRITING_INTRO, clearDraft, countWords, loadDraft, saveDraft } from '@/lib/writing'
import { useAuthStore } from '@/stores/auth'

/**
 * Trang làm một đề Viết (markup FARPzq_* / JWTDEa_session của trang gốc).
 * Luồng: viết (bản nháp tự lưu) → "Kiểm tra & xem mẫu" (khách: chỉ kiểm tra; đã đăng nhập: lưu bài)
 *        → tự chấm theo tiêu chí → (tuỳ chọn) "AI chấm" gửi bài cho Claude.
 */
const props = defineProps<{ slug: string }>()
const emit = defineEmits<{ back: [] }>()
const auth = useAuthStore()

const task = ref<WritingTask | null>(null)
const answers = ref<string[]>([])
const { loading, error, run } = useAsync(async () => {
  const { data } = await api.get(`/writing/tasks/${props.slug}`)
  task.value = data.data
  const n = data.data.type === 'sentence' ? data.data.content.items.length : 1
  const draft = loadDraft(props.slug)
  restored.value = !!draft?.some((a) => a.trim())
  answers.value = Array.from({ length: n }, (_, i) => draft?.[i] ?? '')
})
const restored = ref(false)
onMounted(run)

watch(answers, (v) => { if (task.value) saveDraft(props.slug, v) }, { deep: true })

/* ---------- Đồng hồ: bắt đầu đếm ngược khi gõ phím đầu tiên (giống "tính từ khi gõ") ---------- */
const startedAt = ref<number | null>(null)
const now = ref(Date.now())
let tick: number | undefined
function onType() {
  if (startedAt.value || result.value) return
  // cập nhật luôn "now", nếu không thì nộp trước nhịp đồng hồ đầu tiên sẽ ra thời gian âm
  startedAt.value = now.value = Date.now()
  tick = window.setInterval(() => (now.value = Date.now()), 1000)
}
onBeforeUnmount(() => clearInterval(tick))
const elapsed = computed(() => (startedAt.value ? Math.max(0, Math.floor((now.value - startedAt.value) / 1000)) : 0))
const remaining = computed(() => (task.value?.rules.minutes ?? 0) * 60 - elapsed.value)
const clockState = computed(() => (!startedAt.value ? 'idle' : remaining.value < 0 ? 'over' : 'running'))
const clockText = computed(() => {
  const s = Math.abs(remaining.value)
  const t = `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`
  if (clockState.value === 'idle') return `${t} · tính từ khi gõ`
  return clockState.value === 'over' ? `Quá giờ ${t}` : t
})

/* ---------- Số từ ---------- */
const words = computed(() => countWords(answers.value[0] ?? ''))
const filledCount = computed(() => answers.value.filter((a) => a.trim()).length)
const wordPercent = computed(() => Math.min(100, Math.round((words.value / (task.value?.rules.target_words || 1)) * 100)))

/* ---------- Trợ giúp trước khi viết ---------- */
const help = ref<'vi' | 'hints' | 'phrases' | null>(null)
const editor = ref<HTMLElement | null>(null)
const prompt = ref<HTMLElement | null>(null)
function scrollToCard(i: number) {
  document.getElementById(`sentence-${i}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

/* ---------- Nộp / kiểm tra ---------- */
const result = ref<{ checks: WritingChecks; sample: WritingSample | null } | null>(null)
const submission = ref<WritingSubmission | null>(null)
const busy = ref(false)
const submitError = ref<string | null>(null)
async function finish() {
  if (!task.value) return
  busy.value = true
  submitError.value = null
  try {
    const body = { answers: answers.value, duration_seconds: startedAt.value ? elapsed.value : null }
    if (auth.isLoggedIn) {
      // Đã đăng nhập: lưu bài để xem lại và cho phép AI chấm sau
      const { data } = await api.post(`/writing/tasks/${props.slug}/submissions`, body)
      submission.value = data.data
      result.value = { checks: data.data.checks, sample: data.sample }
    } else {
      const { data } = await api.post(`/writing/tasks/${props.slug}/check`, body)
      result.value = data
    }
    clearInterval(tick)
    clearDraft(props.slug)
  } catch (e) {
    submitError.value = errorMessage(e)
  } finally {
    busy.value = false
  }
}

/* ---------- B: AI chấm ---------- */
const grading = ref(false)
const gradeError = ref<string | null>(null)
async function grade() {
  if (!submission.value) return
  grading.value = true
  gradeError.value = null
  try {
    const { data } = await api.post(`/writing/submissions/${submission.value.id}/grade`)
    submission.value = data.data
  } catch (e) {
    gradeError.value = errorMessage(e)
  } finally {
    grading.value = false
  }
}

/* ---------- A: tự chấm theo tiêu chí ETS ---------- */
const CRITERIA = {
  email: ['Làm đủ mọi yêu cầu của đề (số câu hỏi, đề nghị…)', 'Có lời chào, lý do viết và lời kết', 'Câu đúng ngữ pháp, chỉ vài lỗi nhỏ', 'Giọng lịch sự, ý nối mạch lạc'],
  essay: ['Nêu rõ quan điểm ngay đoạn mở bài', 'Có ít nhất 2 lý do kèm ví dụ cụ thể', 'Bố cục mở bài – thân bài – kết bài rõ', 'Từ vựng và cấu trúc câu đa dạng', 'Ít lỗi ngữ pháp, chính tả'],
}
const ticks = ref<boolean[]>([])
// Viết câu: mỗi câu 2 tiêu chí người học tự đánh giá (ngữ pháp, khớp tranh) + kiểm tra máy (đủ từ, 1 câu)
const sentenceTicks = ref<{ grammar: boolean; picture: boolean }[]>([])
watch(result, () => {
  ticks.value = []
  sentenceTicks.value = answers.value.map(() => ({ grammar: false, picture: false }))
})
const selfScore = computed(() => {
  if (!task.value || !result.value) return 0
  if (task.value.type !== 'sentence') return ticks.value.filter(Boolean).length
  return (result.value.checks.items ?? []).reduce((sum, it, i) => {
    if (!answers.value[i]?.trim()) return sum
    const t = sentenceTicks.value[i]
    return sum + (it.ok ? 1 : 0) + (t?.grammar ? 1 : 0) + (t?.picture ? 1 : 0)
  }, 0)
})

function retry() {
  result.value = null
  submission.value = null
  startedAt.value = null
  answers.value = answers.value.map(() => '')
}

const images = computed(() => task.value?.content.items?.map((i) => i.image_url) ?? [])
const sentencePlaceholder = (w: string[]) => `Một câu có ${w.map((x) => `"${x}"`).join(' và ')}`
</script>

<template>
  <div class="JWTDEa_container" data-practice-panel="writing">
    <LoadingState :loading="loading" :error="error">
      <div v-if="task" class="JWTDEa_session">
        <div class="JWTDEa_sessionBar">
          <button type="button" class="JWTDEa_iconBtn" aria-label="Về danh sách đề" @click="emit('back')"><TmIcon :d="I.arrowLeft" /></button>
          <div class="JWTDEa_sessionTitle">
            <small>{{ task.rules.label }} · {{ task.rules.questions }}</small>
            <h1>{{ task.title }}</h1>
          </div>
          <button v-if="task.type !== 'sentence' && !result" type="button" class="FARPzq_jump" @click="editor?.focus()">Vào viết <TmIcon :d="I.arrowRight" /></button>
        </div>

        <p v-if="restored && !result" class="FARPzq_restoreNote">Đã khôi phục bản nháp lần trước.</p>

        <!-- ===== Đề: viết câu theo tranh ===== -->
        <template v-if="task.type === 'sentence'">
          <section class="JWTDEa_promptCard">
            <details class="FARPzq_instructions">
              <summary>Viết một câu với hai từ cho sẵn</summary>
              <p class="JWTDEa_directions">{{ WRITING_INTRO.sentence }}</p>
              <p v-if="task.focus" class="FARPzq_focus">{{ task.focus }}</p>
            </details>
            <div class="FARPzq_setMeta">
              <span>Đã viết <b>{{ filledCount }}/{{ answers.length }}</b> câu</span>
              <span class="FARPzq_clock" :data-state="clockState" role="timer"><TmIcon :d="I.clock" :size="14" />{{ clockText }}</span>
            </div>
            <div class="FARPzq_pictureNav" role="group" aria-label="Chọn tranh để viết">
              <button v-for="(_, i) in answers" :key="i" type="button" :data-filled="!!answers[i]?.trim()" :aria-label="`Tranh ${i + 1}`" @click="scrollToCard(i)">{{ i + 1 }}</button>
            </div>
          </section>

          <ol class="FARPzq_sentenceList">
            <li v-for="(item, i) in task.content.items" :id="`sentence-${i}`" :key="i" class="FARPzq_sentenceCard">
              <img v-if="item.image_url" :alt="`Tranh câu ${i + 1}`" class="FARPzq_sentenceImage" :loading="i < 2 ? 'eager' : 'lazy'" :src="item.image_url" />
              <div class="FARPzq_sentenceBody">
                <div class="FARPzq_sentenceHead">
                  <span class="FARPzq_sentenceNum">Câu {{ i + 1 }}</span>
                  <span class="FARPzq_keyWords" lang="en">
                    <span v-for="w in item.words" :key="w" class="FARPzq_keyChip" :data-used="result ? !result.checks.items?.[i]?.missing.includes(w) : undefined">{{ w }}</span>
                  </span>
                </div>
                <textarea
                  v-model="answers[i]"
                  class="FARPzq_sentenceInput"
                  rows="2"
                  spellcheck="false"
                  autocapitalize="sentences"
                  lang="en"
                  :readonly="!!result"
                  :aria-label="`Câu ${i + 1}: viết một câu về tranh, dùng ${item.words.join(' và ')}`"
                  :placeholder="sentencePlaceholder(item.words)"
                  @input="onType"
                />
                <!-- Sau khi kiểm tra: kết quả máy + câu mẫu + tự đánh giá -->
                <template v-if="result">
                  <!-- Từ còn thiếu đã tô đỏ ở chip phía trên; ở đây chỉ báo các lỗi khác -->
                  <div v-if="!answers[i]?.trim() || !result.checks.items?.[i]?.one_sentence" class="FARPzq_checkChips">
                    <span v-if="!answers[i]?.trim()" class="FARPzq_flagChip">Chưa viết</span>
                    <span v-else class="FARPzq_flagChip">Viết nhiều hơn 1 câu</span>
                  </div>
                  <div v-if="result.sample?.items?.[i]?.models.length" class="FARPzq_modelLines">
                    <p v-for="m in result.sample.items[i].models" :key="m" class="FARPzq_modelLine" lang="en">{{ m }}</p>
                  </div>
                  <p v-if="result.sample?.items?.[i]?.tip" class="FARPzq_tipLine">{{ result.sample.items[i].tip }}</p>
                  <!-- Tự đánh giá: bấm chip để đánh dấu đạt (mỗi chip +1 điểm, cộng 1 điểm nếu máy kiểm tra đạt) -->
                  <div v-if="answers[i]?.trim() && sentenceTicks[i]" class="FARPzq_checkChips" role="group" aria-label="Tự đánh giá câu này">
                    <button type="button" class="FARPzq_keyChip" :data-used="sentenceTicks[i].grammar || undefined" :aria-pressed="sentenceTicks[i].grammar" @click="sentenceTicks[i].grammar = !sentenceTicks[i].grammar">
                      <TmIcon v-if="sentenceTicks[i].grammar" :d="I.check" :size="14" />Đúng ngữ pháp
                    </button>
                    <button type="button" class="FARPzq_keyChip" :data-used="sentenceTicks[i].picture || undefined" :aria-pressed="sentenceTicks[i].picture" @click="sentenceTicks[i].picture = !sentenceTicks[i].picture">
                      <TmIcon v-if="sentenceTicks[i].picture" :d="I.check" :size="14" />Khớp nội dung tranh
                    </button>
                  </div>
                </template>
              </div>
            </li>
          </ol>
        </template>

        <!-- ===== Đề: email / bài luận ===== -->
        <template v-else>
          <div ref="prompt" class="FARPzq_promptAnchor" tabindex="-1">
            <section class="JWTDEa_promptCard">
              <p class="JWTDEa_directions">{{ WRITING_INTRO[task.type] }}</p>
              <article v-if="task.content.email" class="FARPzq_emailCard" lang="en" aria-label="Email cần trả lời">
                <dl class="FARPzq_emailHead">
                  <dt>From</dt><dd>{{ task.content.email.from }}</dd>
                  <dt>To</dt><dd>{{ task.content.email.to }}</dd>
                  <dt>Subject</dt><dd><b>{{ task.content.email.subject }}</b></dd>
                </dl>
                <div class="FARPzq_emailBody">{{ task.content.email.body }}</div>
              </article>
              <p v-if="task.content.directions" class="FARPzq_taskDirections" lang="en">{{ task.content.directions }}</p>
              <p v-if="task.content.question" class="FARPzq_question" lang="en" style="white-space: pre-line">{{ task.content.question }}</p>
              <ul v-if="task.content.requirements?.length" class="FARPzq_reqList" aria-label="Yêu cầu của đề">
                <li v-for="r in task.content.requirements" :key="r">{{ r }}</li>
              </ul>
              <div v-if="task.content.vietnamese || task.content.hints?.length || task.content.phrases?.length" class="FARPzq_helpRow">
                <button v-if="task.content.vietnamese" type="button" class="FARPzq_helpBtn" :aria-expanded="help === 'vi'" @click="help = help === 'vi' ? null : 'vi'">Nghĩa tiếng Việt</button>
                <button v-if="task.content.hints?.length" type="button" class="FARPzq_helpBtn" :aria-expanded="help === 'hints'" @click="help = help === 'hints' ? null : 'hints'">Gợi ý ý tưởng</button>
                <button v-if="task.content.phrases?.length" type="button" class="FARPzq_helpBtn" :aria-expanded="help === 'phrases'" @click="help = help === 'phrases' ? null : 'phrases'">Cụm từ hữu ích</button>
              </div>
              <p v-if="help === 'vi'" class="JWTDEa_promptVi">{{ task.content.vietnamese }}</p>
              <ul v-if="help === 'hints'" class="JWTDEa_hintList">
                <li v-for="h in task.content.hints" :key="h">{{ h }}</li>
              </ul>
              <ul v-if="help === 'phrases'" class="FARPzq_phraseList">
                <li v-for="p in task.content.phrases" :key="p.en"><b lang="en">{{ p.en }}</b> · {{ p.vi }}</li>
              </ul>
            </section>
          </div>

          <section class="FARPzq_editorCard">
            <div class="FARPzq_editorTop">
              <label for="writing-editor" class="FARPzq_editorLabel">{{ task.type === 'email' ? 'Thư trả lời của bạn' : 'Bài luận của bạn' }}</label>
              <span class="FARPzq_clock" :data-state="clockState" role="timer"><TmIcon :d="I.clock" :size="14" />{{ clockText }}</span>
            </div>
            <textarea
              id="writing-editor"
              ref="editor"
              v-model="answers[0]"
              class="FARPzq_editor"
              :data-type="task.type"
              spellcheck="false"
              autocapitalize="sentences"
              lang="en"
              :readonly="!!result"
              :placeholder="task.type === 'email' ? 'Dear ...,' : 'Viết quan điểm của bạn ở đoạn đầu tiên...'"
              @input="onType"
            />
            <div class="FARPzq_editorFoot">
              <div class="FARPzq_wordMeter">
                <span v-if="task.type === 'email'"><b>{{ words }}</b> từ · nên khoảng 100–150 từ</span>
                <template v-else>
                  <span><b>{{ words }}</b>/{{ task.rules.target_words }} từ</span>
                  <span class="FARPzq_wordBar" aria-hidden="true"><span :style="{ width: `${wordPercent}%` }" /></span>
                </template>
              </div>
              <button type="button" class="FARPzq_jump" @click="prompt?.scrollIntoView({ behavior: 'smooth' })">Xem lại đề</button>
            </div>
          </section>

          <template v-if="result">
            <div class="FARPzq_checkChips">
              <span class="FARPzq_keyChip" :data-used="result.checks.enough">{{ result.checks.word_count }} từ</span>
              <span v-if="!result.checks.enough" class="FARPzq_flagChip">Dưới mức tối thiểu {{ result.checks.min_words }} từ</span>
              <span v-else-if="!result.checks.reached_target" class="FARPzq_flagChip">Nên viết khoảng {{ result.checks.target_words }} từ</span>
            </div>
            <section v-if="result.sample?.model" class="FARPzq_editorCard">
              <div class="FARPzq_editorTop"><span class="FARPzq_editorLabel">Bài mẫu</span></div>
              <p class="FARPzq_modelText" lang="en" style="white-space: pre-line">{{ result.sample.model }}</p>
            </section>
            <section class="FARPzq_editorCard">
              <div class="FARPzq_editorTop"><span class="FARPzq_editorLabel">Tự chấm theo tiêu chí ETS</span></div>
              <div class="FARPzq_selfCheck">
                <h3>Đánh dấu những điều bài của bạn đã làm được (mỗi ý 1 điểm)</h3>
                <label v-for="(c, i) in CRITERIA[task.type]" :key="c"><input v-model="ticks[i]" type="checkbox" /> {{ c }}</label>
              </div>
            </section>
          </template>
        </template>

        <!-- ===== Kết quả chung ===== -->
        <div v-if="result" class="JWTDEa_scoreRow">
          <div class="JWTDEa_scoreTile">
            <span class="JWTDEa_scoreLabel">Tự chấm</span>
            <span class="JWTDEa_scoreValue">{{ selfScore }}/{{ task.max_total }}</span>
          </div>
          <div v-if="submission?.ai_feedback" class="JWTDEa_scoreTile">
            <span class="JWTDEa_scoreLabel">AI chấm</span>
            <span class="JWTDEa_scoreValue">{{ submission.ai_score }}/{{ submission.ai_max }}</span>
          </div>
        </div>

        <WritingFeedback
          v-if="submission?.ai_feedback"
          :feedback="submission.ai_feedback"
          :label="`AI nhận xét · ${task.rules.label}`"
          :images="images"
        />
        <p v-if="gradeError || submitError" class="JWTDEa_alert">{{ gradeError ?? submitError }}</p>

        <div class="FARPzq_actionBar">
          <template v-if="!result">
            <button type="button" class="JWTDEa_primaryBtn" :disabled="busy || !filledCount" @click="finish">
              {{ busy ? 'Đang kiểm tra…' : auth.isLoggedIn ? 'Nộp bài & xem mẫu' : 'Kiểm tra & xem mẫu' }}
            </button>
          </template>
          <template v-else>
            <button type="button" class="JWTDEa_secondaryBtn" @click="retry">Viết lại</button>
            <button v-if="submission && !submission.ai_feedback" type="button" class="JWTDEa_primaryBtn" :disabled="grading" @click="grade">
              <span v-if="grading" class="JWTDEa_spinner" /> {{ grading ? 'AI đang chấm…' : 'AI chấm bài' }}
            </button>
            <RouterLink v-else-if="!auth.isLoggedIn" class="JWTDEa_primaryBtn" :to="`/login?redirect=${encodeURIComponent(`/luyen-tap/viet?task=${slug}`)}`">Đăng nhập để AI chấm</RouterLink>
          </template>
        </div>
        <p v-if="!auth.isLoggedIn" class="FARPzq_scoreNote">Không cần tài khoản vẫn viết và xem bài mẫu được. Đăng nhập rồi quay lại đúng đề này, bản nháp vẫn còn.</p>
        <p class="JWTDEa_privacy">Bản nháp tự lưu trên thiết bị này. Khi bạn chọn AI chấm, bài viết được gửi đến Claude (Anthropic). Bài đã chấm và nhận xét lưu trong lịch sử tài khoản.</p>
      </div>
    </LoadingState>
  </div>
</template>
