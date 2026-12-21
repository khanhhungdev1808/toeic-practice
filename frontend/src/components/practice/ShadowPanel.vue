<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { diffWords, words } from '@/lib/dictation'
import { I } from '@/lib/tmIcons'
import { speak, speakerName, splitSentences, type TranscriptLine } from '@/lib/transcript'

/**
 * Tab "Đọc nhại" (shadowing) của Part 3, 4, markup ILFpcG_* của trang gốc.
 * Mỗi câu: Nghe / Nghe chậm / Đọc cùng (giọng máy đọc, học viên đọc theo), Nói lại (máy nhận giọng nói
 * rồi so từng từ), Thu giọng (ghi âm để tự nghe lại ngữ điệu của mình).
 * Dùng API có sẵn của trình duyệt: speechSynthesis (đọc), SpeechRecognition (nhận giọng, có ở Chrome/Edge),
 * MediaRecorder (ghi âm). Không gửi giọng nói về server của mình.
 */
const props = defineProps<{ lines: TranscriptLine[]; part: number }>()

type WordState = 'correct' | 'misheard' | 'missing'
type Result = { states: WordState[]; score: number; heard: string }

const bySentence = ref(false)
/** Câu hiển thị: theo lượt nói, hoặc tách từng câu nhỏ khi bật "Từng câu" */
const items = computed(() =>
  bySentence.value ? props.lines.flatMap((l) => splitSentences(l.text).map((text) => ({ ...l, text }))) : props.lines,
)
const current = ref(0)
const results = reactive<Record<number, Result>>({})
const playing = ref<{ i: number; kind: 'normal' | 'slow' | 'along' } | null>(null)
const listening = ref<number | null>(null)
const recording = ref<number | null>(null)
const recordings = reactive<Record<number, string>>({})
const error = ref<string | null>(null)

// Đổi cách chia câu hoặc sang đoạn khác thì làm lại từ đầu
watch([bySentence, () => props.lines], () => {
  current.value = 0
  for (const k of Object.keys(results)) delete results[+k]
  for (const k of Object.keys(recordings)) {
    URL.revokeObjectURL(recordings[+k]!)
    delete recordings[+k]
  }
})

const doneCount = computed(() => Object.keys(results).length)
const state = (i: number) => (results[i] ? 'done' : i === current.value ? 'current' : 'todo')
const tone = (score: number) => (score >= 85 ? 'good' : score >= 60 ? 'mid' : 'low')

function play(i: number, kind: 'normal' | 'slow' | 'along') {
  current.value = i
  playing.value = { i, kind }
  speak(items.value[i]!.text, { rate: kind === 'slow' ? 0.75 : 0.95, onEnd: () => (playing.value = null) })
}
const isPlaying = (i: number, kind: string) => playing.value?.i === i && playing.value.kind === kind

/* ---------- Nói lại: nhận giọng nói rồi so với câu gốc ---------- */
// Kiểu của SpeechRecognition chưa có sẵn trong thư viện DOM của TypeScript nên khai báo phần cần dùng
type Recognizer = {
  lang: string
  interimResults: boolean
  maxAlternatives: number
  start(): void
  stop(): void
  onresult: ((e: { results: ArrayLike<ArrayLike<{ transcript: string }>> }) => void) | null
  onerror: ((e: { error: string }) => void) | null
  onend: (() => void) | null
}
const Recognition = (window as unknown as { SpeechRecognition?: new () => Recognizer; webkitSpeechRecognition?: new () => Recognizer })
const RecognizerCtor = Recognition.SpeechRecognition ?? Recognition.webkitSpeechRecognition
let recognizer: Recognizer | null = null

function score(heard: string, expected: string): Result {
  const states: WordState[] = []
  for (const t of diffWords(heard, expected)) {
    if (t.type === 'extra') continue
    states.push(t.type === 'correct' ? 'correct' : t.type === 'incorrect' ? 'misheard' : 'missing')
  }
  const ok = states.filter((s) => s === 'correct').length
  return { states, score: states.length ? Math.round((ok / states.length) * 100) : 0, heard }
}

function sayBack(i: number) {
  error.value = null
  if (listening.value === i) return recognizer?.stop()
  if (!RecognizerCtor) {
    error.value = 'Trình duyệt này chưa hỗ trợ nhận giọng nói. Hãy dùng Chrome hoặc Edge, hoặc bấm "Thu giọng" để tự nghe lại.'
    return
  }
  recognizer?.stop()
  window.speechSynthesis?.cancel()
  current.value = i
  const r = new RecognizerCtor()
  r.lang = 'en-US'
  r.interimResults = false
  r.maxAlternatives = 1
  r.onresult = (e) => {
    const heard = Array.from(e.results).map((x) => x[0]?.transcript ?? '').join(' ')
    results[i] = score(heard, items.value[i]!.text)
    // Đọc xong thì chuyển sang câu tiếp theo chưa làm
    const next = items.value.findIndex((_, k) => k > i && !results[k])
    if (next >= 0) current.value = next
  }
  r.onerror = (e) => {
    if (e.error === 'not-allowed') error.value = 'Chưa có quyền dùng micro. Hãy cho phép micro trong trình duyệt rồi thử lại.'
    else if (e.error === 'no-speech') error.value = 'Chưa nghe thấy giọng của bạn. Thử nói to và rõ hơn.'
    else error.value = 'Không nhận được giọng nói, thử lại nhé.'
  }
  r.onend = () => (listening.value = null)
  recognizer = r
  listening.value = i
  r.start()
}

/* ---------- Thu giọng: ghi âm để tự nghe lại ---------- */
let recorder: MediaRecorder | null = null
async function record(i: number) {
  error.value = null
  if (recording.value !== null) return recorder?.stop()
  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
    const chunks: Blob[] = []
    recorder = new MediaRecorder(stream)
    recorder.ondataavailable = (e) => chunks.push(e.data)
    recorder.onstop = () => {
      stream.getTracks().forEach((t) => t.stop())
      if (recordings[i]) URL.revokeObjectURL(recordings[i]!)
      recordings[i] = URL.createObjectURL(new Blob(chunks, { type: recorder?.mimeType || 'audio/webm' }))
      recording.value = null
    }
    recorder.start()
    recording.value = i
    current.value = i
  } catch {
    error.value = 'Không mở được micro. Hãy cho phép micro trong trình duyệt rồi thử lại.'
  }
}

onBeforeUnmount(() => {
  recognizer?.stop()
  if (recorder?.state === 'recording') recorder.stop()
  window.speechSynthesis?.cancel()
  Object.values(recordings).forEach((u) => URL.revokeObjectURL(u))
})

const wordClass = (i: number, k: number) => {
  const s = results[i]?.states[k]
  return s ? `ILFpcG_${s}` : ''
}
const avg = computed(() => {
  const r = Object.values(results)
  return r.length ? Math.round(r.reduce((a, x) => a + x.score, 0) / r.length) : 0
})
</script>

<template>
  <div class="ILFpcG_wrap">
    <header class="ILFpcG_head">
      <span class="ILFpcG_headIcon"><TmIcon :d="I.mic" :size="20" /></span>
      <div class="ILFpcG_headText">
        <h3 class="ILFpcG_title">Đọc nhại</h3>
        <p class="ILFpcG_sub">Nói lại từng câu giống người nói nhất có thể: cùng tốc độ, nhấn và ngắt câu.</p>
      </div>
      <div class="ILFpcG_progress" role="status" :aria-label="`Đã đọc ${doneCount} trên ${items.length} câu`">
        <span class="ILFpcG_progressCount"><b>{{ doneCount }}</b>/{{ items.length }} câu</span>
        <span class="ILFpcG_progressBar"><i :style="{ width: `${items.length ? (100 * doneCount) / items.length : 0}%` }" /></span>
      </div>
    </header>

    <div class="ILFpcG_toolbar">
      <ol class="ILFpcG_steps" aria-label="Cách làm">
        <li><TmIcon :d="I.volume" :size="13" />Nghe mẫu (chậm nếu cần)</li>
        <li><TmIcon :d="I.users" :size="13" />Đọc cùng giọng mẫu</li>
        <li><TmIcon :d="I.mic" :size="13" />Nói lại một mình</li>
        <li><TmIcon :d="I.checkCircle" :size="13" />Xem máy hiểu từ nào</li>
      </ol>
      <div class="ILFpcG_viewToggles">
        <button type="button" class="ILFpcG_toggleChip" :class="{ ILFpcG_toggleChipActive: bySentence }" :aria-pressed="bySentence" @click="bySentence = !bySentence">
          <span>Từng câu</span>
        </button>
      </div>
    </div>

    <p v-if="error" class="ILFpcG_error" role="alert">{{ error }}</p>
    <p v-if="!items.length" class="ILFpcG_empty">Đoạn này chưa có lời thoại để đọc nhại.</p>

    <ol class="ILFpcG_lines">
      <li v-for="(l, i) in items" :key="`${bySentence}-${i}`" class="ILFpcG_line" :data-state="state(i)" @click="current = i">
        <div class="ILFpcG_lineTop">
          <span class="ILFpcG_num">{{ i + 1 }}</span>
          <span class="ILFpcG_speaker" :data-speaker="l.label ?? undefined">{{ speakerName(l, part) }}</span>
          <span v-if="results[i]" class="ILFpcG_score" :data-tone="tone(results[i]!.score)">{{ results[i]!.score }}%</span>
        </div>
        <p class="ILFpcG_text">
          <button
            v-for="(w, k) in words(l.text)" :key="k" type="button" class="ILFpcG_wordBtn" :class="wordClass(i, k)"
            title="Bấm để nghe phát âm từ này" @click.stop="speak(w.replace(/[^\w'-]/g, ''), { rate: 0.8 })"
          ><span>{{ w }}</span></button>
        </p>
        <p v-if="playing?.i === i && playing.kind === 'along'" class="ILFpcG_along">Đọc to cùng lúc với giọng mẫu, bám theo nhịp và chỗ ngắt hơi.</p>
        <p v-if="results[i]" class="ILFpcG_legend">
          Máy nghe được: “{{ results[i]!.heard || '…' }}”<span class="ILFpcG_legendSep">·</span>
          <span class="ILFpcG_correct">đúng</span><span class="ILFpcG_legendSep">/</span>
          <span class="ILFpcG_misheard">nghe nhầm</span><span class="ILFpcG_legendSep">/</span>
          <span class="ILFpcG_missing">thiếu</span>
        </p>
        <div class="ILFpcG_controls">
          <button type="button" class="ILFpcG_btn" :class="{ ILFpcG_btnPlaying: isPlaying(i, 'normal') }" :aria-pressed="isPlaying(i, 'normal')" @click.stop="play(i, 'normal')"><TmIcon :d="I.volume" :size="15" />Nghe</button>
          <button type="button" class="ILFpcG_btn" :class="{ ILFpcG_btnPlaying: isPlaying(i, 'slow') }" :aria-pressed="isPlaying(i, 'slow')" @click.stop="play(i, 'slow')"><TmIcon :d="I.volume" :size="15" />Nghe chậm (0.75x)</button>
          <button type="button" class="ILFpcG_btn" :class="{ ILFpcG_btnPlaying: isPlaying(i, 'along') }" :aria-pressed="isPlaying(i, 'along')" @click.stop="play(i, 'along')"><TmIcon :d="I.users" :size="15" />Đọc cùng</button>
          <button type="button" class="ILFpcG_btn ILFpcG_mic" :class="{ ILFpcG_micOn: listening === i }" @click.stop="sayBack(i)">
            <span v-if="listening === i" class="ILFpcG_recDot" /><TmIcon v-else :d="I.mic" :size="15" />{{ listening === i ? 'Đang nghe… bấm để dừng' : 'Nói lại' }}
          </button>
          <button type="button" class="ILFpcG_btn" :class="{ ILFpcG_micOn: recording === i }" title="Thu âm giọng của bạn để tự nghe lại và so sánh ngữ điệu" @click.stop="record(i)">
            <span v-if="recording === i" class="ILFpcG_recDot" /><TmIcon v-else :d="I.mic" :size="15" />{{ recording === i ? 'Dừng thu' : 'Thu giọng' }}
          </button>
          <audio v-if="recordings[i]" :src="recordings[i]" controls style="height: 34px" @click.stop />
        </div>
      </li>
    </ol>

    <p v-if="items.length && doneCount === items.length" class="ILFpcG_summary" role="status">
      <TmIcon :d="I.checkCircle" :size="16" />
      Bạn đã đọc nhại đủ {{ items.length }} câu, trung bình máy hiểu {{ avg }}% số từ. Câu nào dưới 85% hãy nghe chậm rồi đọc cùng thêm 2 lượt.
    </p>
  </div>
</template>
