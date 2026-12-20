<script setup lang="ts">
import { ArrowRight, Clock, CircleHelp, Crosshair, BookMarked, Map } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Stats, Topic } from '@/api/types'
import PostcardRow from '@/components/ui/PostcardRow.vue'
import Ring from '@/components/ui/Ring.vue'
import { SCENES } from '@/lib/places'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'
import VocabModes from './VocabModes.vue'

const auth = useAuthStore()
const SESSION = 10
const meta = ref({ review: 0, new: SESSION })
const stats = ref<Stats | null>(null)
const topics = ref<Topic[]>([])

onMounted(async () => {
  const [s, t] = await Promise.all([api.get('/words/session', { params: { limit: SESSION } }), api.get('/topics')])
  meta.value = s.data.meta
  topics.value = t.data.data
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
})

const total = computed(() => stats.value?.words_total ?? topics.value.reduce((s, t) => s + (t.words_count ?? 0), 0))
const known = computed(() => stats.value?.words_known ?? 0)
const learning = computed(() => stats.value?.words_learning ?? 0)
const pct = (n: number) => (total.value ? Math.round((100 * n) / total.value) : 0)
const reviewedToday = computed(() => stats.value?.today.words_reviewed ?? 0)

const modes = [
  { to: '/hoc/ban-tu', icon: Crosshair, title: 'Bắn từ vựng', text: 'Gõ từ tiếng Anh trước khi thẻ rơi chạm đáy.', img: SCENES.haLongNight.img },
  { to: '/hoc/quiz', icon: CircleHelp, title: 'Quiz & Nước rút 60s', text: 'Chọn nghĩa đúng, đua với đồng hồ.', img: SCENES.khueVan.img },
  { to: '/hoc/tra-tu', icon: BookMarked, title: 'Tra từ', text: 'Tìm theo từ hoặc nghĩa, lọc theo chủ đề.', img: SCENES.daLat.img },
]
</script>

<template>
  <LearnTabs />
  <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">Từ vựng hôm nay</h1>
    <VocabModes />
  </div>

  <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
    <!-- Thẻ phiên học -->
    <section class="overflow-hidden rounded-[2rem] border border-border bg-white">
      <div class="relative min-h-64 bg-teal-deep text-white">
        <img :src="SCENES.hoiAn.img" alt="" class="absolute inset-y-0 right-0 h-full w-[60%] object-cover [mask-image:linear-gradient(to_right,transparent,#000_40%)]" />
        <div class="relative p-8 sm:p-10">
          <p class="flex items-center gap-2 text-sm font-extrabold tracking-[.14em] text-gold uppercase"><Map class="size-4" /> Phố cổ Hội An</p>
          <p class="mt-3 text-7xl font-extrabold tracking-tight">{{ meta.review + meta.new }} từ</p>
          <p class="text-2xl font-bold">cho phiên học này</p>
          <p class="mt-3 flex items-center gap-2 text-white/80"><Clock class="size-4" /> ~{{ Math.max(5, Math.round((meta.review + meta.new) * 1.5)) }} phút</p>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-8 p-6 sm:px-10">
        <div><p class="text-2xl font-extrabold">{{ meta.review }}</p><p class="text-fg2">Cần ôn</p></div>
        <div><p class="text-2xl font-extrabold">{{ meta.new }}</p><p class="text-fg2">Từ mới</p></div>
        <RouterLink to="/hoc/flashcard" class="btn-teal ml-auto py-4 pr-3 pl-7 text-lg">
          Bắt đầu học <span class="grid size-10 place-items-center rounded-xl bg-white/15"><ArrowRight class="size-5" /></span>
        </RouterLink>
      </div>
    </section>

    <!-- Mục tiêu & kho từ -->
    <aside class="space-y-8 xl:border-l xl:border-border xl:pl-8">
      <div>
        <p class="text-lg font-bold">Mục tiêu hôm nay</p>
        <div class="mt-4 flex items-center gap-6">
          <Ring :value="reviewedToday" :max="SESSION" />
          <div class="flex-1 space-y-4">
            <div>
              <div class="flex justify-between text-fg2"><span>Đã ôn hôm nay</span><b class="text-fg">{{ Math.min(reviewedToday, SESSION) }}/{{ SESSION }}</b></div>
              <div class="mt-1.5 h-2 rounded-full bg-sunken"><div class="h-2 rounded-full bg-brand-600 transition-all" :style="{ width: `${Math.min(100, (100 * reviewedToday) / SESSION)}%` }" /></div>
            </div>
            <div>
              <div class="flex justify-between text-fg2"><span>Đang học</span><b class="text-fg">{{ learning }}</b></div>
              <div class="mt-1.5 h-2 rounded-full bg-sunken"><div class="h-2 rounded-full bg-accent" :style="{ width: `${Math.min(100, learning)}%` }" /></div>
            </div>
          </div>
        </div>
      </div>
      <div class="border-t border-border pt-7">
        <div class="flex items-baseline justify-between"><p class="text-lg font-bold">Kho từ của bạn</p><span class="text-sm text-fg2">{{ total.toLocaleString('vi-VN') }} từ</span></div>
        <p class="mt-2"><span class="text-4xl font-extrabold">{{ pct(known) }}%</span> <span class="text-fg2">đã thuộc chắc</span></p>
        <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-sunken">
          <div class="bg-brand-600" :style="{ width: `${pct(known)}%` }" />
          <div class="bg-accent" :style="{ width: `${pct(learning)}%` }" />
        </div>
        <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-fg2">
          <span><i class="mr-1 inline-block size-2 rounded-full bg-brand-600" />Đã thuộc <b class="text-fg">{{ known }}</b></span>
          <span><i class="mr-1 inline-block size-2 rounded-full bg-accent" />Đang học <b class="text-fg">{{ learning }}</b></span>
          <span><i class="mr-1 inline-block size-2 rounded-full bg-border" />Chưa học <b class="text-fg">{{ total - known - learning }}</b></span>
        </div>
        <p v-if="!auth.isLoggedIn" class="mt-4 text-sm text-fg2">Đăng nhập để lưu từ đã thuộc.</p>
      </div>
    </aside>
  </div>

  <PostcardRow class="mt-6" to="/tu-vung" :img="SCENES.hoiAn.img" title="Hành trình qua các chủ đề"
    :subtitle="`${topics.length} chủ đề TOEIC · Tài chính, Nhân sự, Văn phòng...`" tone="mint" />

  <div class="mt-6 grid gap-5 md:grid-cols-3">
    <RouterLink v-for="m in modes" :key="m.to" :to="m.to" class="group overflow-hidden rounded-3xl border border-border bg-white transition hover:-translate-y-1 hover:shadow-[var(--shadow-lift)]">
      <img :src="m.img" alt="" class="h-32 w-full object-cover transition duration-500 group-hover:scale-105" />
      <div class="p-5">
        <p class="flex items-center gap-2 text-lg font-bold"><component :is="m.icon" class="size-5 text-brand-600" />{{ m.title }}</p>
        <p class="mt-1 text-fg2">{{ m.text }}</p>
      </div>
    </RouterLink>
  </div>
</template>
