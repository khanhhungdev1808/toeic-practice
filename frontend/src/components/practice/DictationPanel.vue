<script setup lang="ts">
import { computed, nextTick, reactive, ref, watch } from 'vue'
import LoadingState from '@/components/LoadingState.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useAsync } from '@/composables/useAsync'
import { loadLines, practiceLines, type LineSource } from '@/lib/dialogue'
import { analyze, blankIndexes, diffWords, LEVEL_LABEL, norm, words, type DiffToken, type Level } from '@/lib/dictation'
import { I } from '@/lib/tmIcons'
import { speak, speakerName, type TranscriptLine } from '@/lib/transcript'

/**
 * Tab "Chép chính tả" của Part 1–4 (markup DrqCMa_* và O6Kxnq_* của trang gốc).
 * Part 1, 2 chép theo câu hỏi (source = question), Part 3, 4 theo đoạn (source = group, có thêm "Chép cả đoạn").
 * Chỉ nhận chữ của từng dòng lời thoại từ API, KHÔNG có đáp án đúng: nhờ vậy học viên
 * có thể chép trước khi chọn đáp án mà câu không bị tính là bỏ qua.
 * Audio từng dòng đọc bằng giọng máy (Web Speech) vì file gốc là cả đoạn, không cắt theo câu.
 */
const props = defineProps<{ source: LineSource; id: number; title: string; part: number }>()
const emit = defineEmits<{ back: [] }>()

type Mode = 'cloze' | 'full' | 'passage'
type LineState = {
  level: Level
  inputs: Record<number, string>
  revealed: number[]
  hint: boolean
  checked: boolean
  full: string
  frame: boolean
  tiles: number[]
  tokens: DiffToken[] | null
}

const lines = ref<TranscriptLine[]>([])
const idx = ref(0)
const mode = ref<Mode>('cloze')
const methodOpen = ref(false)
const states = reactive<Record<number, LineState>>({})
const done = reactive(new Set<number>())
const box = ref<HTMLElement | null>(null)

const { loading, error, run } = useAsync(async () => {
  lines.value = practiceLines(await loadLines(props.source, props.id))
})

// Sang câu khác thì làm lại từ đầu: dữ liệu và tiến độ chép gắn với từng câu
watch(
  () => `${props.source}:${props.id}`,
  () => {
    lines.value = []
    idx.value = 0
    if (mode.value === 'passage' && props.source !== 'group') mode.value = 'cloze'
    done.clear()
    for (const k of Object.keys(states)) delete states[+k]
    run()
  },
  { immediate: true },
)

const line = computed(() => lines.value[idx.value])
/** Câu đang chép: một dòng, hoặc cả đoạn ở chế độ "Chép cả đoạn" */
const target = computed(() => (mode.value === 'passage' ? lines.value.map((l) => l.text).join(' ') : (line.value?.text ?? '')))
const list = computed(() => words(target.value))
const st = computed<LineState>(() => {
  // Chép cả đoạn lưu riêng ở khoá -1, không lẫn với bài chép từng câu
  const k = mode.value === 'passage' ? -1 : idx.value
  if (!states[k]) states[k] = { level: 'medium', inputs: {}, revealed: [], hint: false, checked: false, full: '', frame: false, tiles: [], tokens: null }
  return states[k]!
})
// Hạt giống cố định theo câu + dòng: mức Dễ luôn khuyết cùng các từ khi quay lại
const blanks = computed(() => blankIndexes(list.value, st.value.level, props.id * 10 + idx.value))
const blankSet = computed(() => new Set(blanks.value))

const speaker = computed(() => (line.value ? speakerName(line.value, props.part) : ''))
const progress = computed(() => (lines.value.length ? Math.round((done.size / lines.value.length) * 100) : 0))

const isRight = (i: number) => norm(st.value.inputs[i] ?? '') === norm(list.value[i] ?? '')
const placeholder = (w: string) => {
  const len = norm(w).length || w.length
  return st.value.hint ? norm(w).charAt(0).toUpperCase() + '·'.repeat(Math.max(len - 1, 0)) : `${len} chữ`
}
function inputClass(i: number) {
  if (st.value.revealed.includes(i)) return 'DrqCMa_correct'
  if (!st.value.checked) return ''
  return isRight(i) ? 'DrqCMa_correct' : 'DrqCMa_incorrect'
}

function go(step: number) {
  const next = idx.value + step
  if (next >= 0 && next < lines.value.length) idx.value = next
}
function setMode(m: Mode) {
  mode.value = m
}
function setLevel(l: Level) {
  st.value.level = l
  st.value.checked = false
}
function reveal(i: number) {
  st.value.inputs[i] = (list.value[i] ?? '').replace(/^[^\w']+|[^\w']+$/g, '')
  if (!st.value.revealed.includes(i)) st.value.revealed.push(i)
}
function revealAll() {
  blanks.value.forEach(reveal)
  checkCloze()
}

const clozeAllRight = computed(() => blanks.value.every(isRight))
function checkCloze() {
  st.value.checked = true
  if (clozeAllRight.value) done.add(idx.value)
}
function checkFull() {
  const tokens = diffWords(st.value.full, target.value)
  st.value.tokens = tokens
  if (mode.value !== 'passage' && analyze(tokens).tone === 'good') done.add(idx.value)
}
const fullScore = computed(() => {
  const t = st.value.tokens
  if (!t) return null
  const expected = t.filter((x) => x.type !== 'extra')
  const ok = expected.filter((x) => x.type === 'correct').length
  return { ok, total: expected.length, pct: expected.length ? Math.round((ok / expected.length) * 100) : 0 }
})
const coach = computed(() => (st.value.tokens ? analyze(st.value.tokens) : null))
const clozeTone = computed(() => (clozeAllRight.value ? 'good' : 'low'))

function firstThree() {
  st.value.full = list.value.slice(0, 3).join(' ') + ' '
}
function toggleTile(i: number) {
  if (!st.value.tiles.includes(i)) st.value.tiles.push(i)
}

/** Phím trong ô điền: Space sang ô sau, Backspace ở ô trống về ô trước, Enter kiểm tra */
function onKey(e: KeyboardEvent, pos: number) {
  const inputs = Array.from(box.value?.querySelectorAll<HTMLInputElement>('input') ?? [])
  const el = e.target as HTMLInputElement
  if (e.key === ' ') {
    e.preventDefault()
    inputs[pos + 1]?.focus()
  } else if (e.key === 'Backspace' && !el.value) {
    e.preventDefault()
    inputs[pos - 1]?.focus()
  } else if (e.key === 'Enter') {
    e.preventDefault()
    checkCloze()
  }
}
function nextLine() {
  go(1)
  nextTick(() => box.value?.querySelector<HTMLInputElement>('input')?.focus())
}
function lower() {
  setLevel('easy')
  if (line.value) speak(line.value.text)
}
function toFull() {
  setMode('full')
}

const steps = [
  { title: 'Nghe 1 lượt không gõ', desc: 'Nắm ý chính và nhịp câu trước khi bắt tay chép.' },
  { title: 'Dừng mỗi 3–5 giây', desc: 'Nghe từng cụm ngắn rồi gõ lại, đừng cố nhớ cả câu dài.' },
  { title: 'Tối đa 3 lần mỗi chỗ', desc: 'Nghe 3 lần vẫn chưa ra thì để trống, đi tiếp để giữ nhịp.' },
  { title: 'Nghe lại chỗ sai & Đọc nhại', desc: 'So với đáp án, nghe lại đúng đoạn sai và đọc nhại theo 2–3 lần.' },
]
const levels = [
  { band: 'Dưới 550', name: 'Cloze', desc: 'Điền từ khuyết, tập trung từ khóa.', mode: 'cloze' as Mode },
  { band: '550–750', name: 'Full', desc: 'Chép cả câu, bắt cả từ chức năng.', mode: 'full' as Mode },
  { band: '750+', name: 'Chép cả đoạn', desc: 'Chép liền nhiều câu, luyện độ bền khi nghe.', mode: 'passage' as Mode },
]
</script>

<template>
  <div class="DrqCMa_container">
    <div class="DrqCMa_topBar">
      <div class="DrqCMa_titleGroup">
        <span class="DrqCMa_titleIcon"><TmIcon :d="I.headphones" :size="18" /></span>
        <span class="DrqCMa_title">{{ title }}</span>
      </div>
      <div class="DrqCMa_modeToggleGroup" role="group" aria-label="Kiểu chép">
        <button type="button" class="DrqCMa_modeBtn" :class="{ DrqCMa_active: mode === 'cloze' }" :aria-pressed="mode === 'cloze'" @click="setMode('cloze')">
          Điền từ khuyết<span class="DrqCMa_modeSuffix"> (Cloze)</span>
        </button>
        <button type="button" class="DrqCMa_modeBtn" :class="{ DrqCMa_active: mode === 'full' }" :aria-pressed="mode === 'full'" @click="setMode('full')">
          Chép cả câu<span class="DrqCMa_modeSuffix"> (Full)</span>
        </button>
        <button v-if="source === 'group'" type="button" class="DrqCMa_modeBtn" :class="{ DrqCMa_active: mode === 'passage' }" :aria-pressed="mode === 'passage'" @click="setMode('passage')">
          Chép cả đoạn
        </button>
      </div>
    </div>

    <section class="O6Kxnq_methodCard">
      <button type="button" class="O6Kxnq_methodToggle" :aria-expanded="methodOpen" @click="methodOpen = !methodOpen">
        <span class="O6Kxnq_methodIcon"><TmIcon :d="I.lesson" :size="16" /></span>
        <span class="O6Kxnq_methodTitle">Cách chép hiệu quả</span>
        <span class="O6Kxnq_methodPill">4 bước chuẩn</span>
        <span class="O6Kxnq_chevron" :class="{ O6Kxnq_chevronOpen: methodOpen }"><TmIcon :d="I.chevronDown" :size="16" /></span>
      </button>
      <div v-if="methodOpen" class="O6Kxnq_methodBody">
        <ol class="O6Kxnq_stepList">
          <li v-for="(s, i) in steps" :key="s.title" class="O6Kxnq_stepItem">
            <span class="O6Kxnq_stepBadge">{{ i + 1 }}</span>
            <div class="O6Kxnq_stepContent">
              <div class="O6Kxnq_stepTitleRow"><span class="O6Kxnq_stepTitle">{{ s.title }}</span></div>
              <p class="O6Kxnq_stepDesc">{{ s.desc }}</p>
            </div>
          </li>
        </ol>
        <div class="O6Kxnq_levelGrid">
          <div v-for="l in levels" :key="l.band" class="O6Kxnq_levelItem" :class="{ O6Kxnq_levelItemActive: l.mode === mode }">
            <span class="O6Kxnq_levelBand">{{ l.band }}</span>
            <span class="O6Kxnq_levelName">{{ l.name }}</span>
            <p class="O6Kxnq_levelDesc">{{ l.desc }}</p>
          </div>
        </div>
      </div>
    </section>

    <LoadingState :loading="loading" :error="error">
      <template v-if="line">
        <div v-if="mode !== 'passage'" class="DrqCMa_lineNavigation">
          <div class="DrqCMa_lineBadge">
            <span class="DrqCMa_speakerTag">{{ speaker }}</span>
            <span>Câu {{ idx + 1 }} / {{ lines.length }}</span>
            <span v-if="done.size" class="DrqCMa_lineProgressPill">{{ progress }}% hoàn thành</span>
          </div>
          <div class="DrqCMa_navBtns">
            <button type="button" class="DrqCMa_navBtn" :disabled="idx === 0" @click="go(-1)">← Câu trước</button>
            <button type="button" class="DrqCMa_navBtn" :disabled="idx >= lines.length - 1" @click="go(1)">Câu tiếp →</button>
          </div>
        </div>

        <div class="DrqCMa_dictationArea">
          <!-- Điền từ khuyết -->
          <template v-if="mode === 'cloze'">
            <div class="DrqCMa_difficultyBar">
              <span class="DrqCMa_difficultyLabel">Độ khó:</span>
              <button
                v-for="(label, l) in LEVEL_LABEL" :key="l" type="button" class="DrqCMa_difficultyBtn"
                :class="{ DrqCMa_difficultyBtnActive: st.level === l }" :aria-pressed="st.level === l" @click="setLevel(l)"
              >{{ label }}</button>
            </div>
            <div ref="box" class="DrqCMa_clozeSentenceBox">
              <template v-for="(w, i) in list" :key="`${idx}-${i}`">
                <span v-if="!blankSet.has(i)" class="DrqCMa_clozeWordSpan">{{ w }}</span>
                <span v-else class="DrqCMa_clozeInputWrap">
                  <input
                    v-model="st.inputs[i]" type="text" class="DrqCMa_clozeInput" :class="inputClass(i)"
                    :style="{ width: `${(norm(w).length || w.length) + 2.5}ch` }" :placeholder="placeholder(w)"
                    :aria-label="`Từ số ${blanks.indexOf(i) + 1}, ${norm(w).length} chữ cái`" autocomplete="off" autocapitalize="off" spellcheck="false"
                    :readonly="st.revealed.includes(i)" @keydown="onKey($event, blanks.indexOf(i))"
                  />
                  <button type="button" class="DrqCMa_wordRevealBtn" title="Hiện từ này" aria-label="Hiện từ này" @click="reveal(i)">
                    <TmIcon :d="I.eye" :size="14" />
                  </button>
                </span>
              </template>
            </div>
            <p class="DrqCMa_clozeKeyTip">
              Mẹo: <kbd>Space</kbd> chuyển nhanh sang ô tiếp theo · <kbd>Backspace</kbd> quay lại ô trước · <kbd>Enter</kbd> kiểm tra. Bấm biểu tượng mắt để mở riêng từng từ.
            </p>
          </template>

          <!-- Chép cả câu -->
          <template v-else>
            <div v-if="st.frame" class="DrqCMa_scaffoldStrip">
              <button
                v-for="(w, i) in list" :key="`${idx}-${i}`" type="button" class="DrqCMa_scaffoldTile"
                :class="{ DrqCMa_scaffoldTileRevealed: st.tiles.includes(i) }" :title="st.tiles.includes(i) ? w : 'Bấm để mở từ này'" @click="toggleTile(i)"
              >{{ st.tiles.includes(i) ? w : `${'·'.repeat(Math.min(norm(w).length, 4))} (${norm(w).length})` }}</button>
            </div>
            <textarea v-model="st.full" class="DrqCMa_fullTextarea" rows="3" spellcheck="false" placeholder="Lắng nghe audio và gõ trọn vẹn câu thoại bạn nghe được vào đây..." />
          </template>

          <div class="DrqCMa_actionRow">
            <div class="DrqCMa_leftControls">
              <button type="button" class="DrqCMa_audioAssistBtn" @click="speak(target)"><TmIcon :d="I.volume" :size="15" /> {{ mode === 'passage' ? 'Nghe cả đoạn' : 'Nghe câu này' }}</button>
              <template v-if="mode === 'cloze'">
                <button type="button" class="DrqCMa_hintBtn" :aria-pressed="st.hint" @click="st.hint = !st.hint"><TmIcon :d="I.tip" :size="15" /> Gợi ý chữ cái đầu</button>
                <button type="button" class="DrqCMa_audioAssistBtn" @click="revealAll"><TmIcon :d="I.eye" :size="15" /> Hiện đáp án</button>
              </template>
              <template v-else>
                <button type="button" class="DrqCMa_hintBtn" :aria-pressed="st.frame" @click="st.frame = !st.frame"><TmIcon :d="I.sliders" :size="15" /> Khung gợi ý từ</button>
                <button type="button" class="DrqCMa_hintBtn" @click="firstThree"><TmIcon :d="I.tip" :size="15" /> Gợi ý 3 từ đầu</button>
              </template>
            </div>
            <div style="display: flex; gap: 10px">
              <button type="button" class="DrqCMa_checkBtn" @click="mode === 'cloze' ? checkCloze() : checkFull()">
                {{ mode === 'cloze' ? 'Kiểm tra từ điền' : 'Kiểm tra chính tả' }}
              </button>
              <button
                v-if="mode !== 'passage' && idx < lines.length - 1" type="button" class="DrqCMa_checkBtn"
                style="background: var(--surface-hover); color: var(--foreground); border: 1px solid var(--border)" @click="nextLine"
              >Câu tiếp theo →</button>
            </div>
          </div>

          <!-- Kết quả điền từ -->
          <div v-if="mode === 'cloze' && st.checked" class="DrqCMa_feedbackCard" role="status">
            <div class="DrqCMa_feedbackHeader">
              <span class="DrqCMa_accuracyBadge" :class="clozeAllRight ? 'DrqCMa_passed' : 'DrqCMa_failed'">
                {{ clozeAllRight ? 'Hoàn hảo! Bạn đã điền chính xác tất cả các từ khuyết.' : 'Có từ chưa chính xác. Hãy quan sát ô viền đỏ hoặc bấm “Gợi ý chữ cái đầu”.' }}
              </span>
            </div>
            <div class="DrqCMa_targetSentenceRevealed"><strong>Câu thoại hoàn chỉnh:</strong> {{ target }}</div>
            <div class="O6Kxnq_clozeCoach" :data-tone="clozeTone">
              <p class="O6Kxnq_clozeCoachText">
                {{ clozeAllRight ? 'Rất tốt! Bạn đã sẵn sàng thử mức Khó hoặc chuyển sang Chép cả câu (Full).' : 'Câu này hơi nhiều từ mới — hạ xuống Dễ (1–2 từ) hoặc bật Gợi ý chữ cái đầu rồi nghe lại 1 lượt.' }}
              </p>
              <div class="O6Kxnq_actionRow">
                <template v-if="clozeAllRight">
                  <button v-if="st.level !== 'hard'" type="button" class="O6Kxnq_pillBtn O6Kxnq_pillBtnPrimary" @click="setLevel('hard')">Nâng lên Khó (cả câu)</button>
                  <button type="button" class="O6Kxnq_pillBtn" @click="toFull">Chuyển sang Chép cả câu (Full)</button>
                </template>
                <template v-else>
                  <button type="button" class="O6Kxnq_pillBtn O6Kxnq_pillBtnPrimary" @click="speak(target)">Nghe lại câu này</button>
                  <button v-if="st.level !== 'easy'" type="button" class="O6Kxnq_pillBtn" @click="lower">Hạ xuống Dễ (1–2 từ)</button>
                </template>
              </div>
            </div>
          </div>

          <!-- Kết quả chép cả câu -->
          <div v-if="mode !== 'cloze' && st.tokens && fullScore && coach" class="DrqCMa_feedbackCard" role="status">
            <div class="DrqCMa_feedbackHeader">
              <span class="DrqCMa_accuracyBadge" :class="coach.tone === 'good' ? 'DrqCMa_passed' : 'DrqCMa_failed'">
                Độ chính xác: {{ fullScore.pct }}% ({{ fullScore.ok }}/{{ fullScore.total }} từ đúng)
              </span>
              <span>{{ coach.tone === 'good' ? 'Tuyệt vời! Khả năng bắt âm của bạn rất tốt.' : 'Hãy chú ý các từ bị thiếu (màu cam) hoặc sai âm đuôi/chính tả (gạch đỏ).' }}</span>
            </div>
            <div class="DrqCMa_diffTokensContainer">
              <template v-for="(t, i) in st.tokens" :key="i">
                <span v-if="t.type === 'correct'" class="DrqCMa_tokenCorrect">{{ t.text }}</span>
                <span v-else-if="t.type === 'incorrect'" class="DrqCMa_tokenIncorrect" :title="`Kỳ vọng: ${t.expected}`">{{ t.text }} ({{ t.expected }})</span>
                <span v-else-if="t.type === 'missing'" class="DrqCMa_tokenMissing" title="Từ này bị thiếu trong bài nghe">[{{ t.expected }}]</span>
                <span v-else class="DrqCMa_tokenExtra" title="Từ thừa">{{ t.text }}</span>
              </template>
            </div>
            <div class="DrqCMa_targetSentenceRevealed"><strong>{{ mode === 'passage' ? 'Đoạn chuẩn:' : 'Câu thoại chuẩn:' }}</strong> {{ target }}</div>
            <section class="O6Kxnq_coachCard" :data-tone="coach.tone">
              <header class="O6Kxnq_coachHead">
                <span class="O6Kxnq_coachHeadIcon"><TmIcon :d="I.sparkles" :size="16" /></span>
                <h3 class="O6Kxnq_coachTitle">Nhận xét nhanh &amp; bước tiếp theo</h3>
                <span class="O6Kxnq_coachBadge">{{ coach.tone === 'good' ? 'Chốt phản xạ' : 'Bắt nhịp lại' }}</span>
              </header>
              <p class="O6Kxnq_coachHeadline">{{ coach.tone === 'good' ? 'Bắt âm rất chắc — chốt sâu bằng Đọc nhại' : 'Câu này hơi dày nối âm hoặc từ mới' }}</p>
              <p class="O6Kxnq_coachSummary">
                {{ coach.tone === 'good'
                  ? 'Bạn nghe ra gần như trọn vẹn câu này. Đọc nhại theo audio 2–3 lượt để giữ phản xạ khi vào phòng thi.'
                  : 'Đừng nản: nghe lại từng cụm 3–5 giây, đối chiếu các nhóm lỗi dưới đây rồi thử lại.' }}
              </p>
              <ul v-if="coach.findings.length" class="O6Kxnq_findingList">
                <li v-for="f in coach.findings" :key="f.chip" class="O6Kxnq_findingItem">
                  <div class="O6Kxnq_findingHead"><span class="O6Kxnq_findingChip">{{ f.chip }}</span><strong>{{ f.title }}</strong></div>
                  <ul class="O6Kxnq_exampleRow"><li v-for="x in f.examples" :key="x" class="O6Kxnq_exampleChip">{{ x }}</li></ul>
                  <p class="O6Kxnq_findingTip">{{ f.tip }}</p>
                </li>
              </ul>
              <div v-if="coach.tone !== 'good'" class="O6Kxnq_nextStepBar">
                <span class="O6Kxnq_nextStepLabel">Gợi ý bước tiếp theo để không bị ngợp:</span>
                <button type="button" class="O6Kxnq_pillBtn O6Kxnq_pillBtnPrimary" @click="setMode('cloze')">Chuyển sang Điền từ khuyết (Cloze)</button>
                <button v-if="!st.frame" type="button" class="O6Kxnq_pillBtn" @click="st.frame = true">Bật khung gợi ý độ dài từ</button>
              </div>
            </section>
          </div>
        </div>
      </template>
      <p v-else-if="!loading" class="DrqCMa_clozeKeyTip">Câu này chưa có lời thoại để chép.</p>
    </LoadingState>

    <div style="display: flex; justify-content: flex-start; padding-top: 8px">
      <button type="button" class="DrqCMa_audioAssistBtn" @click="emit('back')">Quay lại làm bài trắc nghiệm</button>
    </div>
  </div>
</template>
