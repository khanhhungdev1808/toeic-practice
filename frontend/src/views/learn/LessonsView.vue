<script setup lang="ts">
import { ArrowRight, BookOpen, ChevronDown, ChevronRight, Clock, FileText, Headphones, Lightbulb, NotebookPen, Search, Zap } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Stats } from '@/api/types'
import SceneHero from '@/components/ui/SceneHero.vue'
import { catLabel } from '@/lib/categories'
import { PARTS, partInfo } from '@/lib/places'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'

/**
 * Bài học theo Part: mỗi Part chia thành các "dạng câu" (category) lấy từ ngân hàng câu hỏi.
 * Bấm một dạng để luyện riêng dạng đó. Nếu đã đăng nhập thì hiện tỉ lệ đúng của dạng.
 */
const auth = useAuthStore()
const cats = ref<{ part: number; category: string | null; total: number }[]>([])
const stats = ref<Stats | null>(null)
const search = ref('')
const skill = ref<'all' | 'listening' | 'reading'>('all')
const expanded = ref<number | null>(1)
const featured = ref(1)

onMounted(async () => {
  cats.value = (await api.get('/questions/categories')).data.data
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
})

const plain = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase()
const accuracy = (part: number, category: string | null) => stats.value?.by_category.find((c) => c.part === part && c.category === category)

const parts = computed(() => PARTS.map((p) => {
  const list = cats.value.filter((c) => c.part === p.part && c.category)
    .filter((c) => !search.value || plain(catLabel(c.category)).includes(plain(search.value)) || plain(c.category!).includes(plain(search.value)) || plain(p.name).includes(plain(search.value)))
  const practiced = list.filter((c) => accuracy(p.part, c.category)).length
  return { ...p, cats: list, practiced, questions: cats.value.filter((c) => c.part === p.part).reduce((s, c) => s + c.total, 0) }
}).filter((p) => (skill.value === 'all' || p.skill === skill.value) && (!search.value || p.cats.length)))

const listening = computed(() => parts.value.filter((p) => p.skill === 'listening'))
const reading = computed(() => parts.value.filter((p) => p.skill === 'reading'))
const hero = computed(() => partInfo(featured.value))
const totalCats = computed(() => cats.value.filter((c) => c.category).length)
const practicedAll = computed(() => stats.value?.by_category.length ?? 0)

function toggle(part: number) {
  expanded.value = expanded.value === part ? null : part
  featured.value = part
}

const extras = [
  { to: '/ngan-hang', icon: BookOpen, tag: 'Part 5', title: 'Ngân hàng câu Part 5', text: 'Lọc theo dạng câu, chọn đáp án là xem lời giải ngay.' },
  { to: '/hoc/meo-thi', icon: Lightbulb, tag: '7 Part', title: 'Mẹo giải nhanh', text: 'Mẹo và bẫy đề rút ra từ từng câu trong kho đề.' },
  { to: '/hoc/so-tay', icon: NotebookPen, tag: 'Ôn lỗi', title: 'Sổ tay câu sai', text: 'Làm lại những câu bạn từng chọn sai trong đề thi.' },
  { to: '/try', icon: Zap, tag: 'Part 5', title: 'Phản xạ 5 câu', text: 'Khởi động nhanh trong 5 phút, không cần đăng nhập.' },
  { to: '/hoc/ngu-phap', icon: FileText, tag: 'Part 5 & 6', title: 'Ngữ pháp theo chặng', text: 'Các chủ điểm sắp theo mức độ hay gặp trong đề.' },
  { to: '/de-thi', icon: Headphones, tag: 'Full test', title: 'Thi thử 200 câu', text: 'Làm như phòng thi thật, có đồng hồ và chấm điểm.' },
]
</script>

<template>
  <LearnTabs />
  <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">Bài học theo Part</h1>
    <p v-if="auth.isLoggedIn" class="text-lg text-fg2">Đã luyện <b class="text-fg">{{ practicedAll }}/{{ totalCats }}</b> dạng câu</p>
  </div>

  <SceneHero variant="postcard" :img="hero.img" :place="hero.place" min-h="290px">
    <p class="flex items-center gap-2 font-bold text-brand-700"><Clock class="size-4" /> ~10 phút · {{ [1, 2, 5].includes(hero.part) ? '10 câu' : '3 đoạn' }}</p>
    <h2 class="mt-3 text-4xl font-extrabold tracking-tight md:text-5xl">Part {{ hero.part }}: {{ hero.name }}</h2>
    <p class="mt-3 text-lg text-fg2">{{ hero.desc }}</p>
    <RouterLink :to="`/luyen-tap/part/${hero.part}`" class="btn-teal mt-7 w-fit py-4">Bắt đầu học <ArrowRight class="size-5" /></RouterLink>
    <template #corner>
      <RouterLink :to="`/luyen-tap/part/${hero.part}?size=1`" class="flex items-center gap-1.5 rounded-full bg-teal-deep px-4 py-2 font-bold text-white shadow-lg">Thử 1 câu <ChevronDown class="size-4" /></RouterLink>
    </template>
  </SceneHero>

  <div class="mt-6 flex flex-col gap-3 sm:flex-row">
    <label class="flex flex-1 items-center gap-3 rounded-2xl border border-border bg-white px-4">
      <Search class="size-5 text-fg2" /><input v-model="search" class="w-full bg-transparent py-3.5 text-lg outline-none" placeholder="Tìm bài học, dạng câu..." />
    </label>
    <select v-model="skill" class="field sm:!w-64">
      <option value="all">Tất cả ({{ totalCats }} dạng)</option>
      <option value="listening">Nghe hiểu (Part 1–4)</option>
      <option value="reading">Đọc hiểu (Part 5–7)</option>
    </select>
  </div>

  <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
    <section v-for="col in [{ title: 'Nghe hiểu', icon: Headphones, list: listening, tone: 'text-brand-700' }, { title: 'Đọc hiểu', icon: BookOpen, list: reading, tone: 'text-accent-dark' }]"
      v-show="col.list.length" :key="col.title" class="panel p-6 sm:p-7">
      <div class="mb-2 flex items-center justify-between">
        <h2 class="flex items-center gap-2 text-2xl font-bold"><component :is="col.icon" class="size-6" :class="col.tone" />{{ col.title }}</h2>
        <span class="text-fg2">{{ col.list.reduce((s, p) => s + p.cats.length, 0) }} dạng</span>
      </div>
      <div v-for="p in col.list" :key="p.part" class="border-t border-border first:border-t-0">
        <button class="flex w-full items-center gap-4 py-4 text-left" @click="toggle(p.part)">
          <div class="stamp h-16 w-20 shrink-0"><img :src="p.img" alt="" class="size-full rounded-sm object-cover" /></div>
          <div class="min-w-0 flex-1">
            <p class="font-semibold" :class="col.tone">Part {{ p.part }} · {{ p.place }}</p>
            <p class="text-xl font-bold">{{ p.name }}</p>
          </div>
          <div class="text-right">
            <p class="font-bold text-fg2">{{ p.practiced }}/{{ p.cats.length }}</p>
            <div class="mt-1 h-1 w-14 rounded-full bg-sunken"><div class="h-1 rounded-full bg-brand-600" :style="{ width: `${p.cats.length ? (100 * p.practiced) / p.cats.length : 0}%` }" /></div>
          </div>
          <ChevronDown class="size-5 text-fg2 transition" :class="expanded === p.part ? 'rotate-180' : ''" />
        </button>
        <ol v-if="expanded === p.part || search" class="mb-4 space-y-1">
          <li v-for="(c, i) in p.cats" :key="c.category!">
            <RouterLink :to="{ path: `/luyen-tap/part/${p.part}`, query: { category: c.category } }" class="group flex items-center gap-4 rounded-2xl px-3 py-3 hover:bg-hover">
              <span class="grid size-9 shrink-0 place-items-center rounded-full bg-sunken font-bold text-fg2">{{ i + 1 }}</span>
              <div class="min-w-0 flex-1">
                <p class="font-bold">{{ catLabel(c.category) }}</p>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-fg2">
                  <span v-if="accuracy(p.part, c.category)" class="tag-teal">Đúng {{ accuracy(p.part, c.category)!.accuracy }}%</span>
                  <span v-else class="tag">Chưa luyện</span>
                  {{ c.total }} câu trong kho
                </p>
              </div>
              <ChevronRight class="size-5 text-fg2 transition group-hover:translate-x-1" />
            </RouterLink>
          </li>
          <li v-if="!p.cats.length" class="px-3 py-2 text-fg2">Chưa có câu nào được phân dạng.</li>
        </ol>
      </div>
    </section>
  </div>

  <h2 class="mt-10 mb-4 text-2xl font-bold">Học bổ trợ chuyên sâu</h2>
  <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    <RouterLink v-for="e in extras" :key="e.to" :to="e.to" class="panel group flex gap-4 p-6 transition hover:border-brand-500">
      <span class="grid size-11 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700"><component :is="e.icon" class="size-5" /></span>
      <div class="flex-1">
        <p class="text-sm font-extrabold tracking-wide text-brand-700 uppercase">{{ e.tag }}</p>
        <p class="text-lg font-bold">{{ e.title }}</p>
        <p class="text-fg2">{{ e.text }}</p>
      </div>
      <ChevronRight class="size-5 text-fg2 transition group-hover:translate-x-1" />
    </RouterLink>
  </div>
</template>
