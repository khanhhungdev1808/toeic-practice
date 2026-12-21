<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { QuestionDetail, Word } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { clozeCandidates } from '@/lib/reading'
import { I } from '@/lib/tmIcons'
import { reviewWord, shuffle, speak } from '@/lib/words'

/**
 * "Ôn từ trong câu sai" ở trang kết quả (module gốc u2cmJq_*): thẻ vé có cảnh minh hoạ, vài từ xem trước
 * và hai nút Flashcard / Quiz mở hộp thoại ôn ngay trên trang.
 * Từ được chọn từ chính chữ của các câu làm sai (câu hỏi, lựa chọn, lời thoại, đoạn văn), chỉ lấy từ có
 * trong kho từ vựng (POST /words/lookup) để có nghĩa và phiên âm; từ xuất hiện ở câu hỏi/lựa chọn đứng trước.
 */
const props = defineProps<{ questions: QuestionDetail[] }>()

const MAX_WORDS = 10
const words = ref<Word[]>([])
const ready = ref(false)

onMounted(async () => {
  // Chữ gần đáp án (câu hỏi, lựa chọn) trước, lời thoại và đoạn văn sau; đoạn văn chung chỉ lấy một lần
  const near: string[] = []
  const far: string[] = []
  const seenGroup = new Set<number>()
  for (const q of props.questions) {
    near.push(q.stem ?? '', ...q.choices.map((c) => c.text ?? ''))
    far.push(q.transcript ?? '', q.passage ?? '')
    if (q.group && !seenGroup.has(q.group.id)) {
      seenGroup.add(q.group.id)
      far.push(q.group.passage ?? '', q.group.transcript ?? '')
    }
  }
  const nearSet = new Set(clozeCandidates(near.join('\n')))
  const order = [...new Set([...nearSet, ...clozeCandidates(far.join('\n'))])]
  if (!order.length) return void (ready.value = true)
  try {
    const { data } = await api.post('/words/lookup', { words: order.slice(0, 300) })
    const bank = new Map((data.data as Word[]).map((w) => [w.word.toLowerCase(), w]))
    // "Chọn lọc": trong từng nhóm (gần đáp án / còn lại) ưu tiên từ cấp độ cao hơn, từ quá cơ bản xếp sau
    const rank = (w: Word) => (nearSet.has(w.word.toLowerCase()) ? 10 : 0) + (w.band ?? 0)
    words.value = order.map((t) => bank.get(t)).filter((w): w is Word => !!w)
      .sort((a, b) => rank(b) - rank(a)).slice(0, MAX_WORDS)
  } catch { /* lỗi mạng: ẩn thẻ */ }
  ready.value = true
})

/* ---------- Hộp thoại ôn ---------- */
const dialog = ref<HTMLDialogElement | null>(null)
const mode = ref<'flash' | 'quiz'>('flash')
const index = ref(0)
const flipped = ref(false)
const remembered = ref<Record<number, boolean>>({})
const finished = ref(false)

function open(m: 'flash' | 'quiz') {
  mode.value = m
  index.value = 0
  flipped.value = false
  remembered.value = {}
  answers.value = {}
  finished.value = false
  if (m === 'quiz') buildQuiz()
  dialog.value?.showModal()
  nextTick(() => dialog.value?.querySelector<HTMLElement>('h2')?.focus())
}
const close = () => dialog.value?.close()
const current = computed(() => words.value[index.value])
const progress = computed(() => (100 * (index.value + (finished.value ? 1 : 0))) / Math.max(1, words.value.length))
watch(index, () => (flipped.value = false))

function rate(ok: boolean) {
  const w = current.value
  if (!w) return
  remembered.value[w.id] = ok
  void reviewWord(w, ok) // Leitner: chưa nhớ thì về hộp 1, như Flashcard ở mục Học
  if (index.value + 1 < words.value.length) index.value++
  else finished.value = true
}
const rememberedCount = computed(() => Object.values(remembered.value).filter(Boolean).length)

/* ---------- Quiz: chọn nghĩa đúng, phương án nhiễu là nghĩa của từ khác ---------- */
const options = ref<Record<number, string[]>>({})
const answers = ref<Record<number, string>>({})
const filler = ref<Word[]>([])
async function buildQuiz() {
  // Ít từ quá thì mượn thêm nghĩa từ kho để đủ 4 phương án
  if (words.value.length < 4 && !filler.value.length) filler.value = (await api.get('/words/random', { params: { limit: 8 } })).data.data
  const pool = [...words.value, ...filler.value]
  options.value = Object.fromEntries(words.value.map((w) => {
    const others = shuffle(pool.filter((o) => o.id !== w.id && o.meaning !== w.meaning)).slice(0, 3).map((o) => o.meaning)
    return [w.id, shuffle([w.meaning, ...others])]
  }))
}
function answer(m: string) {
  const w = current.value
  if (!w || answers.value[w.id]) return
  answers.value[w.id] = m
  void reviewWord(w, m === w.meaning)
}
function nextQuiz() {
  if (index.value + 1 < words.value.length) index.value++
  else finished.value = true
}
const quizCorrect = computed(() => words.value.filter((w) => answers.value[w.id] === w.meaning).length)
const LABELS = ['A', 'B', 'C', 'D']
</script>

<template>
  <section v-if="ready && words.length" class="u2cmJq_ticket" aria-label="Từ vựng từ câu sai">
    <div class="u2cmJq_scene">
      <span class="T0HsBW_art" aria-hidden="true" style="background-image: url('/journey/hoi-an.svg')" />
      <span class="T0HsBW_place"><TmIcon :d="I.mapPin" :size="15" /> Phố cổ Hội An</span>
      <h2>Ôn từ trong câu sai</h2>
      <p>{{ words.length }} từ chọn lọc · {{ questions.length }} câu</p>
    </div>
    <div class="u2cmJq_stub">
      <div class="u2cmJq_preview">
        <span v-for="w in words.slice(0, 3)" :key="w.id">{{ w.word }}</span>
        <small v-if="words.length > 3">+{{ words.length - 3 }}</small>
      </div>
      <div class="u2cmJq_buttons">
        <button type="button" class="u2cmJq_primary" @click="open('flash')"><TmIcon :d="I.cards" :size="17" /> Flashcard</button>
        <button type="button" class="u2cmJq_secondary" @click="open('quiz')"><TmIcon :d="I.checkCircle" :size="17" /> Quiz</button>
      </div>
    </div>

    <dialog ref="dialog" class="u2cmJq_dialog" aria-label="Ôn từ trong câu sai" @click.self="close">
      <div class="u2cmJq_bar">
        <div>
          <h2 tabindex="-1">{{ mode === 'flash' ? 'Flashcard' : 'Quiz' }} · từ trong câu sai</h2>
          <small>{{ finished ? 'Hoàn thành' : `${index + 1}/${words.length}` }}</small>
        </div>
        <button type="button" class="u2cmJq_icon" aria-label="Đóng" @click="close"><TmIcon :d="I.x" :size="18" /></button>
      </div>
      <div class="u2cmJq_track"><span :style="{ width: `${progress}%` }" /></div>

      <!-- Tổng kết -->
      <div v-if="finished" class="u2cmJq_summary">
        <h3>{{ mode === 'flash' ? `Nhớ ${rememberedCount}/${words.length} từ` : `Đúng ${quizCorrect}/${words.length} câu` }}</h3>
        <p>Từ chưa nhớ được đưa về hộp ôn đầu tiên, sẽ gặp lại trong Từ vựng hôm nay.</p>
        <ul>
          <li v-for="w in words" :key="w.id">
            <b>{{ w.word }}</b> · {{ w.meaning }}
            <span v-if="mode === 'flash' ? remembered[w.id] === false : answers[w.id] !== w.meaning" style="color: var(--warning-text)"> · ôn lại</span>
          </li>
        </ul>
        <div class="u2cmJq_buttons">
          <button type="button" class="u2cmJq_secondary" @click="open(mode)"><TmIcon :d="I.rotate" :size="16" /> Làm lại</button>
          <button type="button" class="u2cmJq_primary" @click="close">Xong</button>
        </div>
      </div>

      <!-- Flashcard: chạm để lật, rồi tự đánh giá nhớ / chưa nhớ -->
      <div v-else-if="mode === 'flash' && current" class="u2cmJq_flash">
        <div class="u2cmJq_postcard"><span class="T0HsBW_art" aria-hidden="true" style="background-image: url('/journey/hoi-an.svg')" /></div>
        <div class="u2cmJq_headword">
          <h3>{{ current.word }}</h3>
          <button type="button" class="u2cmJq_icon" aria-label="Nghe phát âm" @click="speak(current.word)"><TmIcon :d="I.volume" :size="20" /></button>
        </div>
        <p v-if="current.ipa || current.pos" class="u2cmJq_ipa">{{ current.ipa }} <i v-if="current.pos">{{ current.pos }}</i></p>
        <div v-if="flipped" :key="current.id" class="u2cmJq_meaning">
          <strong>{{ current.meaning }}</strong>
          <p v-if="current.example">{{ current.example }}</p>
        </div>
        <button v-else type="button" class="u2cmJq_hint" style="width: 100%; background: none; border-left: 0; border-right: 0; border-bottom: 0; cursor: pointer; font: inherit" @click="flipped = true">
          Nhớ nghĩa trong đầu rồi chạm để lật thẻ
        </button>
        <div v-if="flipped" class="u2cmJq_buttons">
          <button type="button" class="u2cmJq_secondary" @click="rate(false)">Chưa nhớ</button>
          <button type="button" class="u2cmJq_primary" @click="rate(true)">Đã nhớ</button>
        </div>
        <div class="u2cmJq_pager">
          <button type="button" class="u2cmJq_icon" aria-label="Từ trước" :disabled="index === 0" @click="index--"><TmIcon :d="I.chevronLeft" :size="18" /></button>
          <span>{{ index + 1 }} / {{ words.length }}</span>
          <button type="button" class="u2cmJq_icon" aria-label="Từ sau" :disabled="index + 1 >= words.length" @click="index++"><TmIcon :d="I.chevronRight" :size="18" /></button>
        </div>
      </div>

      <!-- Quiz: chọn nghĩa đúng -->
      <div v-else-if="current" class="u2cmJq_flash">
        <div class="u2cmJq_headword">
          <h3>{{ current.word }}</h3>
          <button type="button" class="u2cmJq_icon" aria-label="Nghe phát âm" @click="speak(current.word)"><TmIcon :d="I.volume" :size="20" /></button>
        </div>
        <p v-if="current.ipa" class="u2cmJq_ipa">{{ current.ipa }}</p>
        <div class="u2cmJq_quizBody" role="group" aria-label="Chọn nghĩa đúng">
          <button
            v-for="(m, k) in options[current.id] ?? []" :key="m" type="button" class="u2cmJq_secondary"
            style="width: 100%; justify-content: flex-start; margin-bottom: 8px; text-align: left"
            :style="answers[current.id] ? (m === current.meaning ? 'border-color: var(--success); color: var(--success-text)' : m === answers[current.id] ? 'border-color: var(--danger); color: var(--danger)' : 'opacity: .6') : ''"
            :disabled="!!answers[current.id]" @click="answer(m)"
          ><b>{{ LABELS[k] }}</b> {{ m }}</button>
        </div>
        <div v-if="answers[current.id]" class="u2cmJq_buttons">
          <button type="button" class="u2cmJq_primary" @click="nextQuiz">{{ index + 1 < words.length ? 'Câu tiếp' : 'Xem kết quả' }}</button>
        </div>
      </div>
    </dialog>
  </section>
</template>
