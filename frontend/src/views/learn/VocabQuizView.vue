<script setup lang="ts">
import { ArrowRight, CircleCheck, Clock, Heart, Map, RotateCcw, Shield, Target, Trophy, Volume2, Zap } from 'lucide-vue-next'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '@/api/client'
import type { Topic, Word } from '@/api/types'
import SegTabs from '@/components/ui/SegTabs.vue'
import { SCENES } from '@/lib/places'
import { getRecord, saveRecord, saveWordStatus, shuffle, speak } from '@/lib/words'
import LearnTabs from './LearnTabs.vue'
import VocabModes from './VocabModes.vue'

/**
 * Hai trò chọn nghĩa đúng:
 * - Quiz 10 câu: không tính giờ.
 * - Nước rút 60s: càng nhiều câu đúng càng tốt, sai 3 lần là hết.
 * Đáp án nhiễu là nghĩa của các từ khác lấy ngẫu nhiên cùng lúc. Từ trả lời sai được lưu "đang học".
 */
const route = useRoute()
const router = useRouter()
const mode = ref<'quiz' | 'sprint'>(route.query.mode === 'sprint' ? 'sprint' : 'quiz')
watch(mode, (m) => { router.replace({ query: m === 'sprint' ? { mode: m } : {} }); reset() })

const topics = ref<Topic[]>([])
const topic = ref('')
const pool = ref<Word[]>([])
const index = ref(0)
const picked = ref<string | null>(null)
const correct = ref(0)
const lives = ref(3)
const timeLeft = ref(60)
const state = ref<'intro' | 'play' | 'done'>('intro')
const loading = ref(false)
let timer: number | undefined

const QUIZ_LEN = 10
const LABELS = ['A', 'B', 'C', 'D']
const word = computed(() => pool.value[index.value])
const record = ref(getRecord('sprint'))

/** 4 lựa chọn cho câu hiện tại: nghĩa đúng + 3 nghĩa của từ khác */
const options = computed(() => {
  if (!word.value) return []
  const others = shuffle(pool.value.filter((w) => w.id !== word.value!.id && w.meaning !== word.value!.meaning)).slice(0, 3)
  return shuffle([word.value, ...others]).map((w) => w.meaning)
})

onMounted(async () => {
  topics.value = (await api.get('/topics')).data.data
  if (mode.value === 'quiz') start()
})
onBeforeUnmount(() => clearInterval(timer))

function reset() {
  clearInterval(timer)
  state.value = 'intro'
  if (mode.value === 'quiz') start()
}

async function start() {
  loading.value = true
  const { data } = await api.get('/words/random', { params: { limit: mode.value === 'quiz' ? 40 : 100, topic: topic.value || undefined } })
  pool.value = data.data
  loading.value = false
  index.value = 0
  correct.value = 0
  lives.value = 3
  picked.value = null
  state.value = 'play'
  if (mode.value === 'sprint') {
    timeLeft.value = 60
    clearInterval(timer)
    timer = window.setInterval(() => { if (--timeLeft.value <= 0) finish() }, 1000)
  }
}
watch(topic, () => { if (mode.value === 'quiz' || state.value === 'play') start() })

function choose(meaning: string) {
  if (picked.value || !word.value || state.value !== 'play') return
  picked.value = meaning
  const ok = meaning === word.value.meaning
  if (ok) correct.value++
  else {
    saveWordStatus(word.value, 'learning') // sai thì đưa vào danh sách cần ôn
    if (mode.value === 'sprint' && --lives.value <= 0) return setTimeout(finish, 700)
  }
  // Nước rút chuyển câu nhanh hơn
  setTimeout(next, mode.value === 'sprint' ? 450 : ok ? 800 : 1500)
}

function next() {
  if (state.value !== 'play') return
  picked.value = null
  index.value++
  const end = mode.value === 'quiz' ? index.value >= QUIZ_LEN : index.value >= pool.value.length
  if (end) finish()
}

function finish() {
  clearInterval(timer)
  state.value = 'done'
  if (mode.value === 'sprint') { saveRecord('sprint', correct.value); record.value = getRecord('sprint') }
}

function optClass(m: string) {
  if (!picked.value) return 'border-border bg-white hover:border-brand-500 hover:bg-brand-50/40'
  if (m === word.value?.meaning) return 'border-emerald-500 bg-emerald-50'
  if (m === picked.value) return 'border-rose-400 bg-rose-50'
  return 'border-border bg-white opacity-60'
}

function onKey(e: KeyboardEvent) {
  if ((e.target as HTMLElement).tagName === 'SELECT') return
  const i = ['a', 'b', 'c', 'd'].indexOf(e.key.toLowerCase()) >= 0 ? ['a', 'b', 'c', 'd'].indexOf(e.key.toLowerCase()) : ['1', '2', '3', '4'].indexOf(e.key)
  if (i >= 0 && options.value[i]) choose(options.value[i]!)
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <LearnTabs />
  <div class="mb-6 flex justify-center"><VocabModes /></div>

  <div class="mx-auto max-w-5xl">
    <div class="mb-6 flex justify-center">
      <SegTabs v-model="mode" :items="[{ value: 'quiz', label: 'Quiz 10 câu', icon: Target }, { value: 'sprint', label: 'Nước rút 60s', icon: Zap }]" />
    </div>

    <!-- ===== Nước rút: màn giới thiệu ===== -->
    <section v-if="mode === 'sprint' && state === 'intro'" class="mx-auto max-w-3xl overflow-hidden rounded-[2rem] border border-border bg-white">
      <div class="relative min-h-52 bg-[#4c2a43] text-white">
        <img :src="SCENES.pottery.img" alt="" class="absolute inset-y-0 right-0 h-full w-[60%] object-cover [mask-image:linear-gradient(to_right,transparent,#000_40%)]" />
        <div class="relative p-8">
          <p class="flex items-center gap-2 text-sm font-extrabold tracking-[.14em] text-gold uppercase"><Map class="size-4" />Gốm Lái Thiêu</p>
          <p class="mt-3 text-5xl leading-tight font-extrabold">Nước rút<br />60 giây</p>
        </div>
      </div>
      <div class="p-8 text-center">
        <select v-model="topic" class="field mx-auto max-w-sm text-center font-semibold">
          <option value="">Tất cả {{ topics.length }} chủ đề</option>
          <option v-for="t in topics" :key="t.slug" :value="t.slug">{{ t.name }}</option>
        </select>
        <p class="mx-auto mt-5 max-w-lg text-lg text-fg2">Chọn đúng thật nhiều nghĩa trước khi hết giờ. Mỗi lần chọn sai, bạn mất một mạng.</p>
        <div class="mt-6 grid grid-cols-3 gap-4">
          <div v-for="s in [{ i: Clock, v: '60 giây', l: 'Thời gian' }, { i: Shield, v: '3 mạng', l: 'Lượt sai' }, { i: Trophy, v: record || '--', l: 'Kỷ lục của bạn' }]" :key="s.l" class="rounded-2xl bg-sunken p-5">
            <component :is="s.i" class="mx-auto size-5 text-brand-600" />
            <p class="mt-2 text-2xl font-extrabold">{{ s.v }}</p><p class="text-sm text-fg2">{{ s.l }}</p>
          </div>
        </div>
        <button class="btn-teal mt-6 w-full py-4 text-xl" :disabled="loading" @click="start"><Zap class="size-6" /> Bắt đầu 60 giây</button>
      </div>
    </section>

    <!-- ===== Kết quả ===== -->
    <section v-else-if="state === 'done'" class="panel mx-auto max-w-2xl p-10 text-center">
      <Trophy class="mx-auto size-12 text-accent" />
      <p class="mt-3 text-5xl font-extrabold">{{ correct }}<span v-if="mode === 'quiz'" class="text-2xl text-fg2">/{{ QUIZ_LEN }}</span></p>
      <p class="mt-1 text-lg text-fg2">{{ mode === 'quiz' ? 'câu đúng' : `câu đúng trong 60 giây · kỷ lục ${record}` }}</p>
      <p class="mt-3 text-fg2">Các từ trả lời sai đã được đưa vào phiên Flashcard để ôn lại.</p>
      <div class="mt-6 flex justify-center gap-3">
        <button class="btn-teal" @click="start"><RotateCcw class="size-5" /> Chơi lại</button>
        <RouterLink to="/hoc/flashcard" class="btn-ghost">Ôn bằng Flashcard <ArrowRight class="size-5" /></RouterLink>
      </div>
    </section>

    <!-- ===== Câu hỏi ===== -->
    <section v-else-if="word">
      <div class="mb-4 flex flex-wrap items-center gap-4">
        <p class="text-lg text-fg2">Câu <b class="text-2xl text-fg">{{ index + 1 }}</b><span v-if="mode === 'quiz'">/{{ QUIZ_LEN }}</span></p>
        <span class="flex items-center gap-1 rounded-full bg-brand-50 px-3 py-1 font-bold text-brand-700"><CircleCheck class="size-4" />{{ correct }}</span>
        <template v-if="mode === 'sprint'">
          <span class="flex items-center gap-1 rounded-full px-3 py-1 font-bold" :class="timeLeft <= 10 ? 'bg-rose-100 text-rose-700' : 'bg-sunken'"><Clock class="size-4" />{{ timeLeft }}s</span>
          <span class="flex gap-0.5"><Heart v-for="n in 3" :key="n" class="size-5" :class="n <= lives ? 'fill-rose-500 text-rose-500' : 'text-border'" /></span>
        </template>
        <label class="ml-auto flex items-center gap-2 text-fg2">
          <Target class="size-4" /> Chủ đề
          <select v-model="topic" class="field !w-auto !py-2.5 font-semibold text-fg">
            <option value="">Tất cả chủ đề (ngẫu nhiên)</option>
            <option v-for="t in topics" :key="t.slug" :value="t.slug">{{ t.name }}</option>
          </select>
        </label>
      </div>
      <div v-if="mode === 'quiz'" class="mb-4 flex gap-1.5">
        <span v-for="n in QUIZ_LEN" :key="n" class="h-1.5 flex-1 rounded-full" :class="n - 1 < index ? 'bg-brand-600' : n - 1 === index ? 'bg-accent' : 'bg-sunken'" />
      </div>
      <div v-else class="mb-4 h-1.5 rounded-full bg-sunken"><div class="h-1.5 rounded-full bg-accent transition-all duration-1000 ease-linear" :style="{ width: `${(timeLeft / 60) * 100}%` }" /></div>

      <div class="overflow-hidden rounded-[2rem] border border-border bg-white">
        <div class="relative min-h-56 bg-teal-deep text-white">
          <img :src="SCENES.khueVan.img" alt="" class="absolute inset-y-0 right-0 h-full w-[60%] object-cover [mask-image:linear-gradient(to_right,transparent,#000_45%)]" />
          <div class="relative p-8 sm:p-10">
            <p class="flex items-center gap-2 text-sm font-extrabold tracking-[.14em] text-gold uppercase"><Map class="size-4" />Khuê Văn Các</p>
            <div class="mt-4 flex items-center gap-4">
              <p class="text-6xl font-extrabold tracking-tight">{{ word.word }}</p>
              <button class="grid size-14 place-items-center rounded-full bg-gold text-teal-deep" title="Nghe phát âm" @click="speak(word.word)"><Volume2 class="size-6" /></button>
            </div>
            <p class="mt-3 font-mono text-xl text-white/80">{{ word.ipa }}</p>
          </div>
        </div>
        <div class="p-6 sm:p-8">
          <div class="mb-4 flex items-center justify-between">
            <p class="eyebrow">Chọn nghĩa đúng</p>
            <div class="flex gap-2"><span class="tag">{{ word.pos }}</span><span v-if="word.band" class="tag-teal">Band {{ word.band }}+</span></div>
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <button v-for="(m, i) in options" :key="m" class="flex items-center gap-4 rounded-2xl border-2 px-5 py-4 text-left text-lg transition" :class="optClass(m)" @click="choose(m)">
              <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-sunken font-bold">{{ LABELS[i] }}</span>{{ m }}
            </button>
          </div>
          <p class="mt-5 text-center text-sm text-fg2">Phím tắt <kbd v-for="l in LABELS" :key="l" class="mx-0.5 rounded border border-border bg-app px-1.5 font-bold">{{ l }}</kbd> hoặc <kbd class="rounded border border-border bg-app px-1.5 font-bold">1</kbd>–<kbd class="rounded border border-border bg-app px-1.5 font-bold">4</kbd></p>
        </div>
      </div>
    </section>

    <div v-else class="py-20 text-center text-fg2">Đang chuẩn bị câu hỏi…</div>
  </div>
</template>
