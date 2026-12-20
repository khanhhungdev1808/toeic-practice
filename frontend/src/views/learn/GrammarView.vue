<script setup lang="ts">
import { ArrowRight, Award, BookOpen, ChevronDown, ChevronRight, Search, Sparkles } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Stats } from '@/api/types'
import Ring from '@/components/ui/Ring.vue'
import SceneHero from '@/components/ui/SceneHero.vue'
import { catHint, catLabel, isVocabCategory } from '@/lib/categories'
import { SCENES } from '@/lib/places'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'

/**
 * Ngữ pháp Part 5–6, chia 3 chặng theo mức độ hay gặp trong kho đề:
 * chủ điểm chiếm nhiều câu nhất học trước. Trạng thái mỗi chủ điểm lấy từ tỉ lệ đúng của bạn.
 */
const auth = useAuthStore()
const cats = ref<{ part: number; category: string | null; total: number }[]>([])
const stats = ref<Stats | null>(null)
const filter = ref<'all' | 'new' | 'weak' | 'practicing' | 'solid'>('all')
const search = ref('')

onMounted(async () => {
  cats.value = (await api.get('/questions/categories')).data.data
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
})

/** Gộp các dạng cùng tên ở Part 5 và 6 (gộp cả tên tiếng Anh/Việt trùng nghĩa theo nhãn hiển thị) */
const topics = computed(() => {
  const map = new Map<string, { label: string; hint: string; total: number; parts: Set<number>; raw: { part: number; category: string; total: number }[] }>()
  for (const c of cats.value) {
    if (![5, 6].includes(c.part) || !c.category || isVocabCategory(c.category)) continue
    const label = catLabel(c.category)
    const row = map.get(label) ?? { label, hint: catHint(c.category), total: 0, parts: new Set<number>(), raw: [] }
    row.total += c.total
    row.parts.add(c.part)
    row.raw.push({ part: c.part, category: c.category, total: c.total })
    map.set(label, row)
  }
  const all = [...map.values()].sort((a, b) => b.total - a.total)
  const sum = all.reduce((s, t) => s + t.total, 0) || 1
  return all.map((t) => {
    const done = stats.value?.by_category.filter((s) => t.raw.some((r) => r.part === s.part && r.category === s.category)) ?? []
    const answered = done.reduce((s, d) => s + d.total, 0)
    const acc = answered ? Math.round((100 * done.reduce((s, d) => s + d.correct, 0)) / answered) : null
    const status: keyof typeof STATUS = acc === null ? 'new' : acc < 60 ? 'weak' : acc < 80 ? 'practicing' : 'solid'
    // dạng có nhiều câu nhất trong nhóm: luyện theo dạng đó
    const main = [...t.raw].sort((a, b) => b.total - a.total)[0]!
    return { ...t, share: t.total / sum, acc, status, main }
  })
})

const STATUS = {
  new: { label: 'Chưa học', cls: 'bg-sunken text-fg2' },
  weak: { label: 'Cần củng cố', cls: 'bg-rose-50 text-rose-700' },
  practicing: { label: 'Đang luyện', cls: 'bg-amber-50 text-accent-dark' },
  solid: { label: 'Nắm chắc', cls: 'bg-brand-50 text-brand-700' },
} as const

const plain = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase()
const shown = computed(() => topics.value.filter((t) => (filter.value === 'all' || t.status === filter.value)
  && (!search.value || plain(t.label + ' ' + t.hint).includes(plain(search.value)))))

const STAGES = [
  { n: 1, title: 'Nền tảng hay gặp nhất', goal: '450+', img: SCENES.hoiAn.img, test: 'Nền tảng', desc: 'Mỗi chủ điểm chiếm trên 8% số câu ngữ pháp trong kho đề. Học trước tiên.', min: 0.08, max: 1 },
  { n: 2, title: 'Gặp thường xuyên', goal: '650+', img: SCENES.daLat.img, test: 'Trọng tâm Part 5–6', desc: 'Từ 1% đến 8% số câu: xuất hiện gần như đề nào cũng có.', min: 0.01, max: 0.08 },
  { n: 3, title: 'Ít gặp hơn', goal: '800+', img: SCENES.summit.img, test: 'Nâng cao & bẫy khó', desc: 'Dưới 1% số câu, nhưng hay là câu phân loại điểm cao.', min: 0, max: 0.01 },
]
const stages = computed(() => STAGES.map((s) => ({
  ...s,
  items: shown.value.filter((t) => t.share >= s.min && t.share < s.max),
  learned: topics.value.filter((t) => t.share >= s.min && t.share < s.max && t.status !== 'new').length,
  size: topics.value.filter((t) => t.share >= s.min && t.share < s.max).length,
})))
const learned = computed(() => topics.value.filter((t) => t.status !== 'new').length)
const nextTopic = computed(() => topics.value.find((t) => t.status === 'new' || t.status === 'weak'))
const count = (k: string) => (k === 'all' ? topics.value.length : topics.value.filter((t) => t.status === k).length)
const practiceLink = (t: { main: { part: number; category: string } }) => ({ path: `/luyen-tap/part/${t.main.part}`, query: { category: t.main.category } })
</script>

<template>
  <LearnTabs />

  <SceneHero variant="postcard" :img="SCENES.pottery.img" place="Gốm Lái Thiêu" min-h="280px">
    <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">Ngữ pháp TOEIC</h1>
    <p class="mt-3 text-lg text-fg2">{{ topics.length }} chủ điểm Part 5–6 trong 3 chặng · luyện bằng câu thật trong đề</p>
    <template #corner>
      <RouterLink to="/try" class="flex items-center gap-1.5 rounded-full bg-teal-deep px-4 py-2 font-bold text-white shadow-lg">Thử 5 câu <ChevronDown class="size-4" /></RouterLink>
    </template>
  </SceneHero>

  <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_370px]">
    <div>
      <div class="flex flex-wrap gap-2">
        <button v-for="f in [['all', 'Tất cả'], ['new', 'Chưa học'], ['weak', 'Cần củng cố'], ['practicing', 'Đang luyện'], ['solid', 'Nắm chắc']] as const" :key="f[0]"
          class="rounded-full border px-4 py-2 transition" :class="filter === f[0] ? 'border-brand-600 bg-brand-50 font-bold text-brand-700' : 'border-border bg-white hover:border-brand-500'"
          @click="filter = f[0]">{{ f[1] }} ({{ count(f[0]) }})</button>
      </div>
      <label class="mt-4 flex max-w-sm items-center gap-3 rounded-full border border-border bg-white px-4">
        <Search class="size-4 text-fg2" /><input v-model="search" class="w-full bg-transparent py-3 outline-none" placeholder="Tìm chủ điểm" />
      </label>

      <template v-for="s in stages" :key="s.n">
        <div v-if="s.items.length" class="mt-8">
          <div class="mb-3 flex items-center gap-4">
            <div class="stamp h-16 w-20 shrink-0 -rotate-3"><img :src="s.img" alt="" class="size-full rounded-sm object-cover" /></div>
            <div class="flex-1">
              <span class="tag-teal !text-sm tracking-wide uppercase">Chặng {{ s.n }} · Mục tiêu {{ s.goal }}</span>
              <p class="mt-1 text-2xl font-bold">{{ s.title }}</p>
              <p class="text-fg2">{{ s.desc }}</p>
            </div>
            <span class="font-bold text-fg2">{{ s.learned }}/{{ s.size }}</span>
          </div>
          <div class="panel divide-y divide-border overflow-hidden">
            <RouterLink v-for="(t, i) in s.items" :key="t.label" :to="practiceLink(t)" class="group flex items-center gap-4 px-5 py-4 hover:bg-hover">
              <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-sunken text-lg font-bold text-fg2">{{ i + 1 }}</span>
              <div class="min-w-0 flex-1">
                <p class="text-lg font-bold">{{ t.label }}</p>
                <p class="mt-0.5 flex flex-wrap items-center gap-2 text-fg2">
                  <span class="rounded-md px-2 py-0.5 text-sm font-semibold" :class="STATUS[t.status].cls">{{ STATUS[t.status].label }}<template v-if="t.acc !== null"> · {{ t.acc }}%</template></span>
                  {{ t.hint }}
                </p>
              </div>
              <div class="text-right leading-tight">
                <p class="text-xl font-extrabold">{{ t.total }}</p><p class="text-sm text-fg2">câu</p>
              </div>
              <ChevronRight class="size-5 text-fg2 transition group-hover:translate-x-1" />
            </RouterLink>
          </div>
          <RouterLink :to="{ path: '/luyen-tap/part/5', query: { size: 10 } }"
            class="mt-4 flex items-center gap-4 rounded-3xl border border-dashed border-brand-500/50 bg-brand-50/60 px-5 py-4 hover:bg-brand-50">
            <span class="grid size-10 place-items-center rounded-full bg-white text-brand-700"><Award class="size-5" /></span>
            <div class="flex-1"><p class="font-bold">Kiểm tra chặng {{ s.n }} · {{ s.test }}</p><p class="text-fg2">10 câu Part 5 tổng hợp, chấm từng câu</p></div>
            <ChevronRight class="size-5" />
          </RouterLink>
        </div>
      </template>
      <p v-if="!shown.length" class="py-16 text-center text-fg2">Không có chủ điểm nào khớp bộ lọc.</p>

      <div class="mt-8 grid gap-4 md:grid-cols-2">
        <RouterLink to="/ngan-hang" class="panel flex items-center gap-4 p-5 hover:border-brand-500">
          <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><BookOpen class="size-5" /></span>
          <div class="flex-1"><p class="font-bold">Từ vựng trong Part 5</p><p class="text-fg2">Câu chọn từ đúng nghĩa không phải ngữ pháp: luyện ở Ngân hàng</p></div><ChevronRight class="size-5" />
        </RouterLink>
        <RouterLink to="/hoc/meo-thi" class="panel flex items-center gap-4 p-5 hover:border-brand-500">
          <span class="grid size-11 place-items-center rounded-xl bg-amber-50 text-accent-dark"><Sparkles class="size-5" /></span>
          <div class="flex-1"><p class="font-bold">Mẹo giải nhanh</p><p class="text-fg2">Nhìn vị trí chỗ trống để đoán từ loại trong 5 giây</p></div><ChevronRight class="size-5" />
        </RouterLink>
      </div>
    </div>

    <!-- Cột phải: tiến độ -->
    <aside class="rounded-[2rem] border border-border bg-gradient-to-b from-brand-50 to-[#e2f2ed] p-6 xl:sticky xl:top-6">
      <div class="flex items-center gap-5">
        <Ring :value="learned" :max="topics.length" :size="96" />
        <div><p class="text-2xl font-bold">Tiến độ từng chặng</p><p class="font-semibold text-fg2">Đã luyện {{ learned }}/{{ topics.length }} chủ điểm</p></div>
      </div>
      <div class="mt-5 space-y-2">
        <div v-for="s in stages" :key="s.n" class="flex items-center gap-3 text-sm">
          <span class="w-16 font-semibold">Chặng {{ s.n }}</span>
          <div class="h-2 flex-1 rounded-full bg-white"><div class="h-2 rounded-full bg-brand-600" :style="{ width: `${s.size ? (100 * s.learned) / s.size : 0}%` }" /></div>
          <span class="w-10 text-right text-fg2">{{ s.learned }}/{{ s.size }}</span>
        </div>
      </div>
      <RouterLink v-if="nextTopic" :to="practiceLink(nextTopic)" class="mt-6 flex items-center gap-4 rounded-3xl bg-teal-deep p-5 text-white">
        <div class="flex-1">
          <p class="text-sm text-white/80">{{ nextTopic.status === 'weak' ? 'Cần củng cố' : 'Học tiếp' }} · ~10 phút</p>
          <p class="text-xl font-bold">{{ nextTopic.label }}</p>
        </div>
        <span class="grid size-12 place-items-center rounded-full bg-white text-teal-deep"><ArrowRight class="size-5" /></span>
      </RouterLink>
      <RouterLink to="/luyen-tap/part/5" class="btn-ghost mt-3 w-full">Luyện Part 5 ngẫu nhiên</RouterLink>
    </aside>
  </div>
</template>
