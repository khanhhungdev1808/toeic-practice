<script setup lang="ts">
import { ChevronDown, Search, SlidersHorizontal, Volume2 } from 'lucide-vue-next'
import { onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Paginated, Topic, Word } from '@/api/types'
import SceneHero from '@/components/ui/SceneHero.vue'
import { SCENES } from '@/lib/places'
import { saveWordStatus, speak } from '@/lib/words'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'
import VocabModes from './VocabModes.vue'

/** Thư viện từ vựng: tìm theo từ/nghĩa, lọc theo chủ đề, mức điểm, trạng thái. Tải thêm theo trang. */
const auth = useAuthStore()
const topics = ref<Topic[]>([])
const search = ref('')
const topic = ref('')
const band = ref('')
const status = ref('')
const showFilter = ref(false)
const words = ref<Word[]>([])
const total = ref(0)
const page = ref(1)
const lastPage = ref(1)
const loading = ref(false)
const open = ref<number | null>(null)

async function load(reset = true) {
  if (reset) page.value = 1
  loading.value = true
  const { data } = await api.get<Paginated<Word>>('/words', {
    params: { search: search.value || undefined, topic: topic.value || undefined, band: band.value || undefined, status: status.value || undefined, page: page.value, per_page: 30 },
  })
  words.value = reset ? data.data : [...words.value, ...data.data]
  total.value = data.meta.total
  lastPage.value = data.meta.last_page
  loading.value = false
}

onMounted(async () => {
  topics.value = (await api.get('/topics')).data.data
  load()
})
watch([topic, band, status], () => load())
let debounce: number | undefined
watch(search, () => { clearTimeout(debounce); debounce = window.setTimeout(() => load(), 350) })

function more() { page.value++; load(false) }

const statusText = (w: Word) => (w.status === 'known' ? 'Đã thuộc' : w.status === 'learning' ? 'Đang học' : 'Chưa học')
const statusBars = (w: Word) => (w.status === 'known' ? 4 : w.status === 'learning' ? 2 : 0)
</script>

<template>
  <LearnTabs />
  <div class="mb-6 flex justify-center"><VocabModes title="Tra từ" /></div>

  <SceneHero :img="SCENES.daLat.img" min-h="230px" img-pos="60% 40%">
    <p class="eyebrow mb-2">Ga Đà Lạt · Lâm Đồng</p>
    <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">Thư viện từ vựng</h1>
    <p class="mt-2 text-lg text-fg2">Tra từ Anh – Việt · {{ topics.length }} chủ đề TOEIC</p>
  </SceneHero>

  <!-- Ô tìm kiếm nổi lên trên banner -->
  <div class="relative z-10 mx-4 -mt-10 rounded-3xl border border-border bg-white p-2.5 shadow-[var(--shadow-soft)] sm:mx-8">
    <div class="flex gap-2.5">
      <label class="flex flex-1 items-center gap-3 rounded-2xl border border-border px-4">
        <Search class="size-5 text-fg2" />
        <input v-model="search" class="w-full bg-transparent py-3.5 text-lg outline-none" placeholder="Nhập từ hoặc nghĩa..." />
      </label>
      <button class="flex items-center gap-2 rounded-2xl border border-border px-5 font-semibold" @click="showFilter = !showFilter">
        <SlidersHorizontal class="size-5" /> Bộ lọc <ChevronDown class="size-4 transition" :class="showFilter ? 'rotate-180' : ''" />
      </button>
    </div>
    <div v-if="showFilter" class="mt-2.5 grid gap-2.5 sm:grid-cols-2">
      <select v-model="band" class="field">
        <option value="">Mọi mức điểm</option>
        <option v-for="b in [450, 650, 800]" :key="b" :value="b">Band {{ b }}+</option>
      </select>
      <select v-model="status" class="field" :disabled="!auth.isLoggedIn">
        <option value="">Mọi trạng thái{{ auth.isLoggedIn ? '' : ' (cần đăng nhập)' }}</option>
        <option value="new">Chưa học</option><option value="learning">Đang học</option><option value="known">Đã thuộc</option>
      </select>
    </div>
  </div>

  <!-- Chip chủ đề -->
  <div class="mt-6 flex gap-2 overflow-x-auto pb-2">
    <button class="shrink-0 rounded-full border px-4 py-2 font-semibold transition" :class="!topic ? 'border-brand-600 bg-brand-600 text-white' : 'border-border bg-white hover:border-brand-500'" @click="topic = ''">Tất cả</button>
    <button v-for="t in topics" :key="t.slug" class="shrink-0 rounded-full border px-4 py-2 transition"
      :class="topic === t.slug ? 'border-brand-600 bg-brand-600 font-semibold text-white' : 'border-border bg-white hover:border-brand-500'"
      @click="topic = topic === t.slug ? '' : t.slug">{{ t.name }}</button>
  </div>

  <div class="mt-5 mb-4 flex items-center justify-between">
    <p class="text-lg"><b>{{ total.toLocaleString('vi-VN') }}</b> từ</p>
    <RouterLink to="/hoc/flashcard" class="btn-teal !py-2.5">Học Flashcards</RouterLink>
  </div>

  <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3" :class="{ 'opacity-60': loading }">
    <div v-for="w in words" :key="w.id" class="panel flex flex-col p-6">
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <p class="text-2xl font-bold break-words">{{ w.word }}</p>
          <p class="font-mono text-fg2">{{ w.ipa }} <span v-if="w.pos" class="font-sans">· {{ w.pos }}</span></p>
        </div>
        <button class="grid size-12 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700 hover:bg-brand-100" title="Nghe phát âm" @click="speak(w.word)"><Volume2 class="size-5" /></button>
      </div>
      <p class="mt-3 flex-1 text-lg">{{ w.meaning }}</p>
      <div v-if="open === w.id" class="mt-3 space-y-3">
        <p v-if="w.example" class="rounded-xl border-l-4 border-accent bg-app px-4 py-2 text-fg2 italic">{{ w.example }}</p>
        <p v-if="w.topic" class="text-sm text-fg2">Chủ đề: <RouterLink :to="`/tu-vung/${w.topic.slug}`" class="font-semibold text-brand-700">{{ w.topic.name }}</RouterLink></p>
        <div v-if="auth.isLoggedIn" class="flex gap-2">
          <button class="btn-pill" :class="w.status === 'learning' ? '!border-accent !bg-amber-50 !text-accent-dark' : ''" @click="saveWordStatus(w, 'learning')">Đang học</button>
          <button class="btn-pill" :class="w.status === 'known' ? '!border-brand-600 !bg-brand-600 !text-white' : ''" @click="saveWordStatus(w, 'known')">Đã thuộc</button>
        </div>
      </div>
      <div class="mt-4 flex items-center gap-3 border-t border-border pt-4">
        <span class="flex gap-1"><i v-for="n in 4" :key="n" class="h-1 w-4 rounded-full" :class="n <= statusBars(w) ? 'bg-brand-600' : 'bg-sunken'" /></span>
        <span class="text-fg2">{{ statusText(w) }}</span>
        <span v-if="w.band" class="tag-teal ml-auto">{{ w.band }}+</span>
        <button class="rounded-lg p-1 text-fg2 hover:bg-hover" :class="w.band ? '' : 'ml-auto'" title="Xem thêm" @click="open = open === w.id ? null : w.id">
          <ChevronDown class="size-5 transition" :class="open === w.id ? 'rotate-180' : ''" />
        </button>
      </div>
    </div>
  </div>
  <p v-if="!words.length && !loading" class="py-16 text-center text-fg2">Không tìm thấy từ nào.</p>
  <div v-if="page < lastPage" class="mt-6 text-center"><button class="btn-ghost" :disabled="loading" @click="more">Xem thêm từ</button></div>
</template>
