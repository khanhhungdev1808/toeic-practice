<script setup lang="ts">
import { ArrowRight, BookOpen, Clock, FileText, Headphones, Stamp, Zap } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Stats } from '@/api/types'
import PracticeTabs from '@/components/PracticeTabs.vue'
import SceneHero from '@/components/ui/SceneHero.vue'
import { catLabel } from '@/lib/categories'
import { PARTS, partInfo, SCENES } from '@/lib/places'
import { getStamps } from '@/lib/stamps'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const cats = ref<{ part: number; category: string | null; total: number }[]>([])
const stats = ref<Stats | null>(null)
const stamps = ref(getStamps())

onMounted(async () => {
  cats.value = (await api.get('/questions/categories')).data.data
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
})

const count = (p: number) => cats.value.filter((c) => c.part === p).reduce((s, c) => s + c.total, 0)
const kinds = (p: number) => cats.value.filter((c) => c.part === p && c.category).length

/** Gợi ý: dạng câu yếu nhất (đã làm >= 3 câu), chưa có dữ liệu thì Part chưa có dấu */
const weak = computed(() => stats.value?.by_category.find((c) => c.total >= 3))
const suggestPart = computed(() => partInfo(weak.value?.part ?? PARTS.find((p) => !stamps.value.includes(p.part))?.part ?? 5))
const suggestLink = computed(() => ({ path: `/luyen-tap/part/${suggestPart.value.part}`, query: weak.value ? { category: weak.value.category } : {} }))

const boosts = [
  { to: '/try', icon: Zap, title: 'Phản xạ 5 câu Part 5', text: 'Khởi động nhanh, chấm từng câu' },
  { to: '/hoc/quiz?mode=sprint', icon: Clock, title: 'Nước rút 60 giây', text: 'Chọn nghĩa từ vựng đua với đồng hồ' },
  { to: '/ngan-hang', icon: BookOpen, title: 'Ngân hàng Part 5', text: 'Lọc theo dạng, xem lời giải ngay' },
  { to: '/de-thi', icon: FileText, title: 'Thi thử 200 câu', text: 'Đủ 7 Part, có đồng hồ 120 phút' },
]
</script>

<template>
  <PracticeTabs />
  <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">Luyện tập</h1>
    <span v-if="auth.user?.target_score" class="text-fg2">Mục tiêu {{ auth.user.target_score }}</span>
  </div>

  <SceneHero :img="SCENES.daLat.img" min-h="280px" class="!border-brand-500/40 !bg-gradient-to-r !from-paper !via-paper !to-white">
    <p class="eyebrow mb-3">Gợi ý hôm nay · {{ weak ? 'dạng bạn sai nhiều nhất' : 'trạm chưa đi qua' }}</p>
    <h2 class="text-3xl font-extrabold tracking-tight md:text-4xl">
      Part {{ suggestPart.part }}: {{ weak ? catLabel(weak.category) : suggestPart.name }}
    </h2>
    <p class="mt-3 text-lg text-fg2">{{ weak ? `Bạn đang đúng ${weak.accuracy}% (${weak.correct}/${weak.total} câu). Luyện thêm để kéo lên.` : suggestPart.desc }}</p>
    <div class="mt-6 flex items-center gap-5">
      <RouterLink :to="suggestLink" class="btn-teal">Bắt đầu <ArrowRight class="size-5" /></RouterLink>
      <span class="flex items-center gap-1.5 text-fg2"><Clock class="size-4" /> khoảng 10 phút</span>
    </div>
  </SceneHero>

  <h2 class="mt-10 mb-4 text-2xl font-bold">Tự chọn bài luyện</h2>
  <div class="grid gap-6 lg:grid-cols-2">
    <div v-for="col in [{ title: 'Luyện Nghe', sub: 'Part 1–4', icon: Headphones, skill: 'listening', tone: 'text-brand-700' }, { title: 'Luyện Đọc', sub: 'Part 5–7', icon: BookOpen, skill: 'reading', tone: 'text-accent-dark' }]" :key="col.title">
      <div class="mb-3 flex items-center justify-between">
        <p class="flex items-center gap-2 text-xl font-bold" :class="col.tone"><component :is="col.icon" class="size-5" />{{ col.title }}</p>
        <span class="text-fg2">{{ col.sub }}</span>
      </div>
      <div class="space-y-4">
        <RouterLink v-for="p in PARTS.filter((x) => x.skill === col.skill)" :key="p.part" :to="`/luyen-tap/part/${p.part}`"
          class="group flex items-center gap-5 rounded-3xl border border-border bg-white p-3 pr-6 transition hover:border-brand-500 hover:shadow-[var(--shadow-soft)]">
          <div class="relative h-24 w-36 shrink-0 overflow-hidden rounded-2xl">
            <img :src="p.img" alt="" class="size-full object-cover transition duration-500 group-hover:scale-110" />
            <span v-if="stamps.includes(p.part)" class="absolute top-1.5 right-1.5 grid size-7 place-items-center rounded-full border-2 border-white bg-accent-dark text-white" title="Đã có dấu"><Stamp class="size-3.5" /></span>
          </div>
          <div class="min-w-0 flex-1">
            <p class="font-semibold"><span class="font-extrabold" :class="col.tone">PART {{ p.part }}</span> · {{ p.place }}</p>
            <p class="text-xl font-bold">{{ p.name }}</p>
            <p class="text-fg2">{{ count(p.part) }} câu · {{ kinds(p.part) }} dạng</p>
          </div>
          <ArrowRight class="size-5 text-brand-700 transition group-hover:translate-x-1" />
        </RouterLink>
        <div v-if="col.skill === 'reading'" class="flex items-center gap-5 rounded-3xl border border-dashed border-accent/60 bg-[#fff8ef] p-5">
          <span class="grid size-16 shrink-0 place-items-center rounded-full border-2 border-accent-dark/70 text-xl font-extrabold text-accent-dark">{{ stamps.length }}/7</span>
          <div><p class="text-lg font-bold">Dấu bưu thiếp</p><p class="text-fg2">Hoàn thành một lượt luyện ở mỗi Part để nhận dấu của trạm đó.</p></div>
        </div>
      </div>
    </div>
  </div>

  <h2 class="mt-10 mb-4 text-2xl font-bold">Luyện tăng tốc & thử sức</h2>
  <div class="grid gap-4 md:grid-cols-2">
    <RouterLink v-for="b in boosts" :key="b.to" :to="b.to" class="panel group flex items-center gap-4 p-5 hover:border-brand-500">
      <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-700"><component :is="b.icon" class="size-5" /></span>
      <div class="flex-1"><p class="text-lg font-bold">{{ b.title }}</p><p class="text-fg2">{{ b.text }}</p></div>
      <ArrowRight class="size-5 text-fg2 transition group-hover:translate-x-1" />
    </RouterLink>
  </div>
</template>
