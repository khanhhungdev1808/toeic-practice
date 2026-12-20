<script setup lang="ts">
import { Flag, Heart, RotateCcw, Shield, Sparkles, Trophy, Type, Zap } from 'lucide-vue-next'
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Topic, Word } from '@/api/types'
import { SCENES } from '@/lib/places'
import { getRecord, saveRecord, saveWordStatus } from '@/lib/words'
import LearnTabs from './LearnTabs.vue'
import VocabModes from './VocabModes.vue'

/**
 * Trò "Bắn từ vựng": thẻ nghĩa tiếng Việt rơi dần xuống, gõ đúng từ tiếng Anh trước khi chạm đáy.
 * Mỗi 10 từ đúng là qua một mốc, thẻ rơi nhanh hơn. Trượt 3 thẻ là hết lượt.
 * Dùng requestAnimationFrame để thẻ rơi mượt theo thời gian thực.
 */
const topics = ref<Topic[]>([])
const topic = ref('')
const hint = ref<'first' | 'pattern'>('first')
const state = ref<'intro' | 'play' | 'done'>('intro')

const pool = ref<Word[]>([])
const current = ref<Word | null>(null)
const y = ref(0) // 0 = trên cùng, 1 = chạm đáy
const x = ref(30) // vị trí ngang (%)
const typed = ref('')
const score = ref(0)
const lives = ref(3)
const missed = ref<Word[]>([])
const flash = ref<{ text: string; ok: boolean } | null>(null)
const record = ref(getRecord('shooter'))
const input = ref<HTMLInputElement>()
let raf = 0
let last = 0
let cursor = 0

const level = computed(() => Math.floor(score.value / 10))
const fallSeconds = computed(() => Math.max(4, 11 - level.value * 1.2))

/** chuẩn hoá để so sánh: chữ thường, bỏ khoảng trắng thừa */
const norm = (s: string) => s.toLowerCase().trim().replace(/\s+/g, ' ')

/** Gợi ý: "d_______" hoặc cả từ mờ */
const hintText = computed(() => {
  const w = current.value?.word ?? ''
  if (hint.value === 'pattern') return w
  return w.split(' ').map((p) => p.charAt(0) + '_'.repeat(Math.max(0, p.length - 1))).join(' ')
})

onMounted(async () => { topics.value = (await api.get('/topics')).data.data })
onBeforeUnmount(() => cancelAnimationFrame(raf))

async function start() {
  const { data } = await api.get('/words/random', { params: { limit: 100, topic: topic.value || undefined } })
  pool.value = data.data
  score.value = 0
  lives.value = 3
  missed.value = []
  cursor = 0
  state.value = 'play'
  spawn()
  last = performance.now()
  raf = requestAnimationFrame(loop)
  await nextTick()
  input.value?.focus()
}

function spawn() {
  if (cursor >= pool.value.length) cursor = 0
  current.value = pool.value[cursor++] ?? null
  y.value = 0
  x.value = 8 + Math.random() * 44
  typed.value = ''
}

function loop(now: number) {
  const dt = (now - last) / 1000
  last = now
  y.value += dt / fallSeconds.value
  if (y.value >= 1) miss()
  if (state.value === 'play') raf = requestAnimationFrame(loop)
}

function show(text: string, ok: boolean) {
  flash.value = { text, ok }
  setTimeout(() => (flash.value = null), 1100)
}

function miss() {
  if (!current.value) return
  missed.value.push(current.value)
  saveWordStatus(current.value, 'learning') // trượt thì đưa vào danh sách cần ôn
  show(current.value.word, false)
  if (--lives.value <= 0) return end()
  spawn()
}

/** Gõ đúng là tự bắn, không cần Enter */
function onType() {
  if (current.value && norm(typed.value) === norm(current.value.word)) {
    score.value++
    show(score.value % 10 === 0 ? `Qua mốc ${score.value}! Tăng tốc` : '+1', true)
    spawn()
  }
}

function end() {
  state.value = 'done'
  cancelAnimationFrame(raf)
  saveRecord('shooter', score.value)
  record.value = getRecord('shooter')
}
</script>

<template>
  <LearnTabs />
  <div class="mb-6 flex justify-center"><VocabModes title="Bắn từ vựng" /></div>

  <section class="grid overflow-hidden rounded-[2rem] border border-border bg-white lg:grid-cols-[1.1fr_1fr]">
    <!-- Sân chơi -->
    <div class="relative h-[540px] overflow-hidden bg-[#0d2a3a]">
      <img :src="SCENES.haLongNight.img" alt="" class="absolute inset-0 size-full object-cover opacity-90" />
      <div class="absolute inset-0 bg-gradient-to-b from-[#0d2a3a]/70 via-transparent to-[#0d2a3a]/40" />
      <div class="relative pt-8 text-center text-white">
        <p class="text-sm font-extrabold tracking-[.2em] text-gold">HẠ LONG · VỀ ĐÊM</p>
        <p class="mt-1 text-5xl font-extrabold drop-shadow-lg">Bắn từ vựng</p>
      </div>
      <!-- vạch đáy -->
      <div class="absolute inset-x-0 bottom-14 h-0.5 bg-gradient-to-r from-transparent via-amber-300 to-transparent shadow-[0_0_14px_#fcd34d]" />

      <!-- thẻ rơi -->
      <div v-if="state === 'play' && current" class="absolute w-[46%] rounded-2xl border-2 border-gold/70 bg-[#123447]/95 px-5 py-4 text-center text-white shadow-2xl"
        :style="{ left: `${x}%`, top: `calc(${y} * (100% - 11rem) + 6.5rem)` }">
        <p class="text-lg font-bold">{{ current.meaning }}</p>
        <p class="mt-1 font-mono text-2xl font-bold tracking-widest" :class="hint === 'pattern' ? 'text-white/40' : 'text-gold'">{{ hintText }}</p>
      </div>
      <!-- thẻ minh hoạ ở màn giới thiệu -->
      <div v-else-if="state === 'intro'" class="absolute top-[52%] left-1/2 w-60 -translate-x-1/2 rounded-2xl border-2 border-gold/70 bg-[#123447]/95 px-5 py-4 text-center text-white shadow-2xl">
        <p class="text-lg font-bold">trung tâm thành phố</p>
        <p class="mt-1 font-mono text-2xl font-bold tracking-widest text-gold">d_______</p>
      </div>

      <Transition enter-from-class="opacity-0 scale-75" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition duration-500">
        <p v-if="flash" class="absolute inset-x-0 top-1/3 text-center text-3xl font-extrabold drop-shadow-lg" :class="flash.ok ? 'text-emerald-300' : 'text-rose-300'">{{ flash.ok ? flash.text : `✗ ${flash.text}` }}</p>
      </Transition>
    </div>

    <!-- Bảng điều khiển -->
    <div class="flex flex-col justify-center p-8 sm:p-10">
      <template v-if="state === 'intro'">
        <p class="text-lg text-fg2">Gõ từ tiếng Anh trước khi thẻ chạm vạch sáng. Trượt một thẻ, mất một mạng.</p>
        <p class="mt-6 mb-2 text-sm font-bold tracking-wider text-fg2 uppercase">Cách chơi</p>
        <div class="grid grid-cols-2 gap-3">
          <button v-for="o in [{ v: 'first', i: Sparkles, t: 'Nhớ và gõ', d: 'Gợi ý chữ đầu' }, { v: 'pattern', i: Type, t: 'Gõ theo mẫu', d: 'Hiện từ tiếng Anh' }] as const" :key="o.v"
            class="rounded-2xl border-2 p-4 text-left transition" :class="hint === o.v ? 'border-brand-500 bg-brand-50' : 'border-transparent bg-sunken'" @click="hint = o.v">
            <p class="flex items-center gap-2 font-bold"><component :is="o.i" class="size-4 text-brand-600" />{{ o.t }}</p>
            <p class="text-sm text-fg2">{{ o.d }}</p>
          </button>
        </div>
        <p class="mt-6 mb-2 text-sm font-bold tracking-wider text-fg2 uppercase">Nguồn từ</p>
        <select v-model="topic" class="field font-semibold">
          <option value="">Tất cả {{ topics.length }} chủ đề</option>
          <option v-for="t in topics" :key="t.slug" :value="t.slug">{{ t.name }} · {{ t.words_count }} từ</option>
        </select>
        <button class="btn-teal mt-6 w-full py-4 text-xl" @click="start"><Zap class="size-6" /> Bắt đầu bắn từ</button>
        <p class="mt-5 flex justify-center gap-6 font-semibold text-fg2">
          <span class="flex items-center gap-1"><Flag class="size-4" />Mốc mỗi 10 từ</span>
          <span class="flex items-center gap-1"><Shield class="size-4" />3 mạng</span>
          <span class="flex items-center gap-1"><Trophy class="size-4" />Kỷ lục {{ record }}</span>
        </p>
      </template>

      <template v-else-if="state === 'play'">
        <div class="flex items-center justify-between">
          <div><p class="text-fg2">Điểm</p><p class="text-5xl font-extrabold">{{ score }}</p></div>
          <div class="text-right">
            <p class="text-fg2">Mốc {{ level + 1 }} · thẻ rơi {{ fallSeconds.toFixed(0) }}s</p>
            <p class="mt-1 flex justify-end gap-1"><Heart v-for="n in 3" :key="n" class="size-6" :class="n <= lives ? 'fill-rose-500 text-rose-500' : 'text-border'" /></p>
          </div>
        </div>
        <input ref="input" v-model="typed" class="field mt-8 py-4 text-center font-mono text-2xl" placeholder="Gõ từ tiếng Anh..." autocomplete="off" autocapitalize="off" spellcheck="false" @input="onType" />
        <p class="mt-3 text-center text-sm text-fg2">Gõ đúng là tự bắn, không cần Enter.</p>
        <button class="btn-ghost mt-8" @click="end">Dừng</button>
      </template>

      <template v-else>
        <Trophy class="size-12 text-accent" />
        <p class="mt-3 text-5xl font-extrabold">{{ score }} <span class="text-2xl text-fg2">từ</span></p>
        <p class="text-fg2">Kỷ lục của bạn: <b>{{ record }}</b></p>
        <div v-if="missed.length" class="mt-6">
          <p class="mb-2 font-bold">Từ bị lỡ (đã lưu để ôn):</p>
          <ul class="space-y-1.5">
            <li v-for="w in missed" :key="w.id" class="rounded-xl bg-sunken px-4 py-2"><b>{{ w.word }}</b> · <span class="text-fg2">{{ w.meaning }}</span></li>
          </ul>
        </div>
        <button class="btn-teal mt-6" @click="start"><RotateCcw class="size-5" /> Chơi lại</button>
      </template>
    </div>
  </section>
</template>
