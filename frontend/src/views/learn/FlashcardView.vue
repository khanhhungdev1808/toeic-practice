<script setup lang="ts">
import { ArrowRight, Check, Map, RotateCcw, Volume2, X } from 'lucide-vue-next'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Word } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import { PARTS } from '@/lib/places'
import { saveWordStatus, speak } from '@/lib/words'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'
import VocabModes from './VocabModes.vue'

/**
 * Phiên flashcard 10 từ (từ cần ôn trước, rồi từ mới).
 * Lật thẻ -> tự đánh giá "Chưa nhớ" (lưu là đang học, mai ôn lại) hoặc "Đã thuộc".
 */
const auth = useAuthStore()
const words = ref<Word[]>([])
const index = ref(0)
const flipped = ref(false)
const results = ref<Record<number, 'learning' | 'known'>>({})

const { loading, error, run } = useAsync(async () => {
  words.value = (await api.get('/words/session', { params: { limit: 10 } })).data.data
  index.value = 0
  results.value = {}
  flipped.value = false
})
onMounted(run)

const card = computed(() => words.value[index.value])
const finished = computed(() => words.value.length > 0 && index.value >= words.value.length)
const knownCount = computed(() => Object.values(results.value).filter((r) => r === 'known').length)
// mỗi thẻ một cảnh khác nhau cho đỡ nhàm
const scene = computed(() => PARTS[index.value % PARTS.length]!)

function answer(status: 'learning' | 'known') {
  if (!card.value) return
  results.value[card.value.id] = status
  saveWordStatus(card.value, status)
  flipped.value = false
  index.value++
}

function onKey(e: KeyboardEvent) {
  if (!card.value || (e.target as HTMLElement).tagName === 'INPUT') return
  if (e.key === ' ') { e.preventDefault(); flipped.value = !flipped.value }
  if (e.key === '1' || e.key === 'ArrowLeft') answer('learning')
  if (e.key === '2' || e.key === 'ArrowRight') answer('known')
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <LearnTabs />
  <div class="mb-6 flex justify-center"><VocabModes title="Flashcard" /></div>

  <LoadingState :loading="loading" :error="error">
    <div class="mx-auto max-w-3xl">
      <!-- Tổng kết -->
      <div v-if="finished" class="panel overflow-hidden text-center">
        <img :src="PARTS[4]!.img" alt="" class="h-40 w-full object-cover" />
        <div class="p-8">
          <p class="eyebrow">Hoàn thành phiên học</p>
          <p class="mt-2 text-5xl font-extrabold">{{ knownCount }}/{{ words.length }} <span class="text-2xl text-fg2">từ đã thuộc</span></p>
          <p class="mt-3 text-fg2">{{ words.length - knownCount }} từ chưa nhớ sẽ được đưa vào phiên ôn ngày mai.</p>
          <p v-if="!auth.isLoggedIn" class="mt-2 text-sm text-accent-dark">Bạn chưa đăng nhập nên kết quả chưa được lưu.</p>
          <div class="mt-6 flex flex-wrap justify-center gap-3">
            <button class="btn-teal" @click="run"><RotateCcw class="size-5" /> Học 10 từ nữa</button>
            <RouterLink to="/hoc/quiz" class="btn-ghost">Kiểm tra bằng Quiz <ArrowRight class="size-5" /></RouterLink>
          </div>
        </div>
      </div>

      <div v-else-if="card">
        <!-- Tiến độ -->
        <div class="mb-4 flex items-center gap-4">
          <p class="shrink-0 text-lg text-fg2">Thẻ <b class="text-2xl text-fg">{{ index + 1 }}</b>/{{ words.length }}</p>
          <div class="flex flex-1 gap-1.5">
            <span v-for="(w, i) in words" :key="w.id" class="h-1.5 flex-1 rounded-full"
              :class="results[w.id] === 'known' ? 'bg-brand-600' : results[w.id] === 'learning' ? 'bg-accent' : i === index ? 'bg-accent/50' : 'bg-sunken'" />
          </div>
        </div>

        <!-- Thẻ lật -->
        <button class="flip block h-[400px] w-full text-left [perspective:1600px]" @click="flipped = !flipped">
          <div class="relative size-full transition-transform duration-500 [transform-style:preserve-3d]" :class="flipped ? '[transform:rotateY(180deg)]' : ''">
            <!-- Mặt trước: từ tiếng Anh -->
            <div class="absolute inset-0 overflow-hidden rounded-[2rem] bg-teal-deep text-white [backface-visibility:hidden]">
              <img :src="scene.img" alt="" class="absolute inset-y-0 right-0 h-full w-[55%] object-cover [mask-image:linear-gradient(to_right,transparent,#000_45%)]" />
              <div class="relative flex h-full flex-col p-10">
                <p class="flex items-center gap-2 text-sm font-extrabold tracking-[.14em] text-gold uppercase"><Map class="size-4" />{{ scene.place }}</p>
                <div class="my-auto">
                  <div class="flex items-center gap-4">
                    <p class="text-6xl font-extrabold tracking-tight">{{ card.word }}</p>
                    <span class="grid size-14 place-items-center rounded-full bg-gold text-teal-deep" title="Nghe phát âm" @click.stop="speak(card.word)"><Volume2 class="size-6" /></span>
                  </div>
                  <p class="mt-3 font-mono text-xl text-white/80">{{ card.ipa }}</p>
                  <p class="mt-4 flex gap-2"><span class="rounded-full bg-white/15 px-3 py-1 text-sm">{{ card.pos }}</span><span v-if="card.band" class="rounded-full bg-white/15 px-3 py-1 text-sm">Band {{ card.band }}+</span><span v-if="card.status === 'learning'" class="rounded-full bg-accent px-3 py-1 text-sm font-bold">Cần ôn</span></p>
                </div>
                <p class="text-white/70">Thử nhớ nghĩa rồi bấm để lật thẻ · phím cách</p>
              </div>
            </div>
            <!-- Mặt sau: nghĩa -->
            <div class="absolute inset-0 flex flex-col justify-center rounded-[2rem] border border-border bg-paper p-10 [backface-visibility:hidden] [transform:rotateY(180deg)]">
              <p class="eyebrow">{{ card.word }} · {{ card.pos }} <span v-if="card.topic">· {{ card.topic.name }}</span></p>
              <p class="mt-3 text-4xl leading-tight font-extrabold text-brand-700">{{ card.meaning }}</p>
              <p v-if="card.example" class="mt-6 rounded-2xl border-l-4 border-accent bg-white px-5 py-4 text-lg text-fg2 italic">{{ card.example }}</p>
            </div>
          </div>
        </button>

        <div class="mt-5 grid grid-cols-2 gap-4">
          <button class="btn-ghost py-4 text-lg" @click="answer('learning')"><X class="size-5 text-accent-dark" /> Chưa nhớ <kbd class="ml-1 rounded border border-border px-1.5 text-xs text-fg2">1</kbd></button>
          <button class="btn-teal py-4 text-lg" @click="answer('known')"><Check class="size-5" /> Đã thuộc <kbd class="ml-1 rounded border border-white/30 px-1.5 text-xs">2</kbd></button>
        </div>
      </div>

      <div v-else class="panel p-10 text-center">
        <p class="text-2xl font-bold">Bạn đã học hết kho từ! 🎉</p>
        <RouterLink to="/hoc/tra-tu" class="btn-teal mt-5">Mở thư viện từ</RouterLink>
      </div>
    </div>
  </LoadingState>
</template>
