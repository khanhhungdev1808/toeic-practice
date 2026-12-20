<script setup lang="ts">
import { Bookmark, ChevronDown, Lightbulb, RotateCcw, Search, Target } from 'lucide-vue-next'
import { onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Paginated, QuestionDetail } from '@/api/types'
import ChoiceList from '@/components/ChoiceList.vue'
import StemText from '@/components/StemText.vue'
import { catLabel } from '@/lib/categories'
import { SCENES } from '@/lib/places'
import LearnTabs from './LearnTabs.vue'

/**
 * Mẹo thi: mỗi câu trong kho đề có "mẹo giải nhanh". Trang này gom các mẹo đó theo Part,
 * cho tìm kiếm, lưu mẹo (localStorage) và mở lại câu gốc để thử.
 */
const part = ref<number | 'saved' | null>(null)
const search = ref('')
const tips = ref<QuestionDetail[]>([])
const today = ref<QuestionDetail[]>([])
const counts = ref<Record<number, number>>({})
const total = ref(0)
const page = ref(1)
const lastPage = ref(1)
const loading = ref(false)
const open = ref<number | null>(null)
const tried = ref<Record<number, string>>({})
const showToday = ref(true)
const saved = ref<number[]>(JSON.parse(localStorage.getItem('saved_tips') ?? '[]'))
watch(saved, (v) => localStorage.setItem('saved_tips', JSON.stringify(v)), { deep: true })

async function load(reset = true) {
  if (reset) page.value = 1
  loading.value = true
  if (part.value === 'saved') {
    // mẹo đã lưu: tải từng câu theo id
    const list = await Promise.all(saved.value.map((id) => api.get(`/questions/${id}`).then((r) => r.data.data).catch(() => null)))
    tips.value = list.filter(Boolean)
    lastPage.value = 1
  } else {
    const { data } = await api.get<Paginated<QuestionDetail>>('/questions', {
      params: { has_tip: 1, part: part.value || undefined, search: search.value || undefined, page: page.value, per_page: 12 },
    })
    tips.value = reset ? data.data : [...tips.value, ...data.data]
    lastPage.value = data.meta.last_page
    if (!part.value && !search.value) total.value = data.meta.total
  }
  loading.value = false
}

onMounted(async () => {
  load()
  today.value = (await api.get('/questions', { params: { has_tip: 1, random: 1, per_page: 3 } })).data.data
  // đếm số mẹo từng Part cho các ô lọc
  const res = await Promise.all([1, 2, 3, 4, 5, 6, 7].map((p) => api.get('/questions', { params: { has_tip: 1, part: p, per_page: 1 } })))
  res.forEach((r, i) => (counts.value[i + 1] = r.data.meta.total))
})
watch(part, () => load())
let debounce: number | undefined
watch(search, () => { clearTimeout(debounce); debounce = window.setTimeout(() => load(), 350) })

function toggleSave(id: number) {
  saved.value = saved.value.includes(id) ? saved.value.filter((x) => x !== id) : [...saved.value, id]
}
/** Câu đầu tiên của mẹo làm tiêu đề, phần còn lại làm nội dung */
function split(tip: string | null) {
  const t = (tip ?? '').trim()
  const m = t.match(/^(.{20,110}?[.:!?])\s+(.*)$/s)
  return m ? { title: m[1]!.replace(/[.:]$/, ''), body: m[2]! } : { title: t, body: '' }
}
</script>

<template>
  <LearnTabs />

  <!-- Banner tối -->
  <section class="relative overflow-hidden rounded-[2rem] bg-teal-deep text-white">
    <img :src="SCENES.khueVan.img" alt="" class="absolute inset-y-0 right-0 hidden h-full w-[55%] object-cover [mask-image:linear-gradient(to_right,transparent,#000_40%)] sm:block" />
    <div class="relative p-8 sm:p-10">
      <p class="text-sm font-extrabold tracking-[.14em] text-gold uppercase">Văn Miếu · Hà Nội</p>
      <h1 class="mt-2 text-5xl font-extrabold tracking-tight">Mẹo thi</h1>
      <p class="mt-2 text-lg text-white/85">{{ total.toLocaleString('vi-VN') }} mẹo giải nhanh rút từ câu thật · 7 Part</p>
      <div class="mt-7 flex flex-wrap gap-3">
        <RouterLink to="/try" class="inline-flex items-center gap-2 rounded-2xl bg-gold px-6 py-3 font-bold text-teal-deep hover:brightness-95"><Target class="size-5" /> Kiểm tra 5 câu</RouterLink>
        <button class="inline-flex items-center gap-2 rounded-2xl border border-white/30 px-6 py-3 font-bold hover:bg-white/10" @click="part = 'saved'"><Bookmark class="size-5" /> Mẹo đã lưu ({{ saved.length }})</button>
      </div>
    </div>
  </section>

  <label class="mt-6 flex items-center gap-3 rounded-2xl border border-border bg-white px-4">
    <Search class="size-5 text-fg2" /><input v-model="search" class="w-full bg-transparent py-3.5 text-lg outline-none" placeholder="Tìm mẹo hoặc bẫy đề..." />
  </label>
  <div class="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-8">
    <button v-for="p in [null, 1, 2, 3, 4, 5, 6, 7]" :key="String(p)" class="rounded-2xl border px-2 py-2.5 text-center transition"
      :class="part === p ? 'border-brand-600 bg-brand-600 text-white' : 'border-border bg-white hover:border-brand-500'" @click="part = p">
      <p class="font-bold">{{ p ? `Part ${p}` : 'Tất cả' }}</p>
      <p class="text-sm" :class="part === p ? 'text-white/80' : 'text-fg2'">{{ p ? counts[p] ?? '…' : total }}</p>
    </button>
  </div>

  <!-- Mẹo nên ôn hôm nay -->
  <div v-if="today.length && part !== 'saved'" class="mt-5 rounded-3xl border border-amber-200 bg-[#fff8ef] p-5">
    <button class="flex w-full items-center gap-3 text-left" @click="showToday = !showToday">
      <span class="grid size-10 place-items-center rounded-full bg-amber-100 text-accent-dark"><Lightbulb class="size-5" /></span>
      <span class="flex-1 text-lg font-bold">Mẹo nên ôn hôm nay</span>
      <ChevronDown class="size-5 transition" :class="showToday ? 'rotate-180' : ''" />
    </button>
    <ul v-if="showToday" class="mt-4 space-y-2">
      <li v-for="t in today" :key="t.id" class="rounded-2xl bg-white px-4 py-3"><span class="tag-teal mr-2">Part {{ t.part }}</span>{{ t.tip }}</li>
    </ul>
  </div>

  <div class="mt-5 grid gap-4 lg:grid-cols-2" :class="{ 'opacity-60': loading }">
    <article v-for="t in tips" :key="t.id" class="panel flex flex-col p-6">
      <div class="flex items-center gap-2">
        <span class="tag-teal">Part {{ t.part }}</span>
        <span v-if="t.category" class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-700">{{ catLabel(t.category) }}</span>
        <span v-if="t.level" class="tag-teal">{{ t.level }}+</span>
        <button class="ml-auto grid size-10 place-items-center rounded-xl border border-border" :class="saved.includes(t.id) ? 'bg-brand-600 text-white' : 'text-fg2 hover:bg-hover'" title="Lưu mẹo" @click="toggleSave(t.id)">
          <Bookmark class="size-4" :class="saved.includes(t.id) ? 'fill-white' : ''" />
        </button>
      </div>
      <h3 class="mt-4 text-xl leading-snug font-bold">{{ split(t.tip).title }}</h3>
      <p v-if="split(t.tip).body" class="mt-2 text-fg2">{{ split(t.tip).body }}</p>
      <button class="mt-4 flex items-center gap-1 self-start font-semibold text-brand-700" @click="open = open === t.id ? null : t.id">
        {{ open === t.id ? 'Ẩn câu gốc' : 'Thử câu gốc' }} <ChevronDown class="size-4 transition" :class="open === t.id ? 'rotate-180' : ''" />
      </button>
      <div v-if="open === t.id" class="mt-4 space-y-4 border-t border-border pt-4">
        <audio v-if="t.audio_url || t.group?.audio_url" :src="(t.audio_url || t.group?.audio_url)!" controls class="w-full" />
        <p v-if="t.group?.passage" class="max-h-56 overflow-auto rounded-2xl bg-app p-4 text-sm whitespace-pre-line">{{ t.group.passage }}</p>
        <StemText v-if="t.stem" :text="t.stem" />
        <ChoiceList :choices="t.choices" :selected="tried[t.id]" :answer="tried[t.id] ? t.answer : null" @select="(l) => (tried[t.id] = l)" />
        <button v-if="tried[t.id]" class="flex items-center gap-1 text-sm text-fg2" @click="delete tried[t.id]"><RotateCcw class="size-4" /> Làm lại</button>
      </div>
    </article>
  </div>
  <p v-if="!tips.length && !loading" class="py-16 text-center text-fg2">{{ part === 'saved' ? 'Bạn chưa lưu mẹo nào. Bấm biểu tượng dấu trang trên thẻ mẹo để lưu.' : 'Không tìm thấy mẹo nào.' }}</p>
  <div v-if="page < lastPage" class="mt-6 text-center"><button class="btn-ghost" :disabled="loading" @click="page++; load(false)">Xem thêm mẹo</button></div>
</template>
