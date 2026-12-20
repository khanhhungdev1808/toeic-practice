<script setup lang="ts">
import { ArrowRight, Award, BookOpen, CalendarDays, Check, Flame, Target, Trophy, Zap } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Stats } from '@/api/types'
import PostcardRow from '@/components/ui/PostcardRow.vue'
import SceneHero from '@/components/ui/SceneHero.vue'
import { currentWeek, daysUntil, greeting, isDone, longDate, todayKey, weekdayShort } from '@/lib/daily'
import { PARTS, partInfo, SCENES } from '@/lib/places'
import { useAuthStore } from '@/stores/auth'

/**
 * Trang "Hôm nay": gợi ý 3 bước học trong ngày dựa trên dữ liệu thật
 * (số từ đã ôn hôm nay, dạng câu yếu nhất, đề đã làm hôm nay).
 */
const auth = useAuthStore()
const stats = ref<Stats | null>(null)
const loaded = ref(false)

onMounted(async () => {
  if (auth.isLoggedIn) {
    try { stats.value = (await api.get('/me/stats')).data } catch { /* bỏ qua: vẫn hiện lộ trình mặc định */ }
  }
  loaded.value = true
})

const WORD_GOAL = 10
const minutes = computed(() => auth.user?.daily_minutes ?? 30)

/** Part cần luyện: Part có dạng câu tỉ lệ đúng thấp nhất (đã làm ít nhất 3 câu), mặc định Part 5 */
const focusPart = computed(() => {
  const weak = stats.value?.by_category.find((c) => c.total >= 3)
  return partInfo(weak?.part ?? 5)
})

const steps = computed(() => {
  const s = stats.value
  const wordsToday = s?.today.words_reviewed ?? 0
  return [
    {
      key: 'vocab', eyebrow: 'Từ vựng', title: `Học ${WORD_GOAL} từ mới & ôn từ sắp quên`, minutes: 10,
      sub: wordsToday ? `Đã ôn ${wordsToday}/${WORD_GOAL} từ hôm nay` : 'Thử nhớ nghĩa trước khi lật thẻ.',
      to: '/hoc/flashcard', done: wordsToday >= WORD_GOAL,
    },
    {
      key: 'practice', eyebrow: `Part ${focusPart.value.part}`, title: `Luyện Part ${focusPart.value.part}: ${focusPart.value.name}`, minutes: 10,
      sub: s?.by_category.length ? 'Chọn theo dạng câu bạn đang làm sai nhiều nhất.' : focusPart.value.desc,
      to: `/luyen-tap/part/${focusPart.value.part}`, done: isDone('practice'),
    },
    minutes.value >= 60
      ? { key: 'test', eyebrow: 'Đề thi', title: 'Làm 1 đề thi thử có tính giờ', minutes: 120, sub: 'Chấm điểm và xem lời giải ngay sau khi nộp.', to: '/de-thi', done: (s?.today.attempts ?? 0) > 0 }
      : { key: 'notebook', eyebrow: 'Sổ tay', title: 'Ôn lại câu từng làm sai', minutes: 5, sub: 'Làm lại trước khi đọc lời giải.', to: '/hoc/so-tay', done: isDone('notebook') },
  ]
})
const doneCount = computed(() => steps.value.filter((s) => s.done).length)
const current = computed(() => steps.value.find((s) => !s.done))
const currentIndex = computed(() => (current.value ? steps.value.indexOf(current.value) : -1))

// Nhịp học tuần này
const week = computed(() => currentWeek().map((d) => ({
  label: weekdayShort(d), key: todayKey(d),
  active: stats.value?.activity_days.includes(todayKey(d)) ?? false,
  today: todayKey(d) === todayKey(), future: d > new Date(),
})))

/** Trạm hôm nay: mỗi ngày trong tuần ứng với một Part (7 Part = 7 ngày) */
const stationToday = computed(() => PARTS[(new Date().getDay() + 6) % 7]!)

const examDays = computed(() => (auth.user?.exam_date ? daysUntil(auth.user.exam_date) : null))
const accuracyText = computed(() => (stats.value?.accuracy == null ? '—' : `${stats.value.accuracy}%`))
</script>

<template>
  <!-- Lời chào -->
  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold">{{ greeting() }}<span v-if="auth.user">, {{ auth.user.name }}</span></h1>
      <p class="text-fg2">{{ longDate() }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 font-semibold">
      <RouterLink to="/tai-khoan" class="flex items-center gap-1.5 text-brand-700 hover:underline">
        <Target class="size-4" />
        <template v-if="auth.user?.target_score">TOEIC {{ auth.user.target_score }}+ · Đổi</template>
        <template v-else>Chưa chọn mục tiêu · Chọn</template>
      </RouterLink>
      <RouterLink to="/tai-khoan" class="flex items-center gap-1.5 text-fg2 hover:text-fg">
        <CalendarDays class="size-4" />
        <template v-if="examDays !== null">Còn <b class="text-accent-dark">{{ examDays }}</b> ngày tới ngày thi</template>
        <template v-else>Chưa chọn ngày thi</template>
      </RouterLink>
    </div>
  </div>

  <!-- Banner: bước tiếp theo -->
  <SceneHero :img="SCENES.hoiAn.img" badge="HỘI AN" badge-note="Đèn lồng bên sông Hoài" img-pos="70% 40%">
    <template v-if="current">
      <p class="eyebrow mb-3">Bước {{ currentIndex + 1 }}/3 · {{ current.eyebrow }}</p>
      <h2 class="text-4xl leading-tight font-extrabold tracking-tight md:text-5xl">{{ current.title }}</h2>
      <div class="mt-7 flex items-center gap-3">
        <RouterLink :to="current.to" class="btn-teal px-7 py-4 text-lg">Học ngay · {{ current.minutes }} phút <ArrowRight class="size-5" /></RouterLink>
        <span class="grid size-7 place-items-center rounded-lg border border-border bg-white text-sm font-bold">{{ currentIndex + 1 }}</span>
      </div>
    </template>
    <template v-else>
      <p class="eyebrow mb-3">Hoàn thành 3/3 bước</p>
      <h2 class="text-4xl leading-tight font-extrabold tracking-tight md:text-5xl">Xong lộ trình hôm nay! 🎉</h2>
      <p class="mt-3 text-lg text-fg2">Còn sức thì thử thêm một bài nhanh, không thì hẹn mai nhé.</p>
      <RouterLink to="/hoc/quiz" class="btn-teal mt-7 w-fit">Quiz 10 từ <ArrowRight class="size-5" /></RouterLink>
    </template>
  </SceneHero>

  <PostcardRow class="mt-6" to="/luyen-tap" :img="stationToday.img" title="7 ngày vòng quanh Việt Nam"
    :subtitle="`Trạm hôm nay: ${stationToday.place} · Part ${stationToday.part} ${stationToday.name}`" />

  <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
    <!-- Lộ trình hôm nay -->
    <section class="panel p-6 sm:p-8">
      <div class="flex items-start justify-between gap-4">
        <div>
          <h2 class="text-2xl font-bold">Lộ trình hôm nay</h2>
          <p class="text-fg2">Dự kiến {{ steps.reduce((s, x) => s + (x.minutes > 60 ? 0 : x.minutes), 0) }} phút · mục tiêu {{ minutes }} phút/ngày</p>
        </div>
        <RouterLink to="/tien-do" class="flex items-center gap-1 font-semibold text-brand-700">Tiến độ <ArrowRight class="size-4" /></RouterLink>
      </div>
      <div class="mt-6 flex items-center gap-3">
        <div class="flex flex-1 gap-1.5">
          <span v-for="s in steps" :key="s.key" class="h-2 flex-1 rounded-full" :class="s.done ? 'bg-brand-600' : 'bg-sunken'" />
        </div>
        <span class="font-bold">{{ doneCount }}/3 <span class="font-normal text-fg2">bước</span></span>
      </div>

      <ol class="mt-6 space-y-2">
        <li v-for="(s, i) in steps" :key="s.key">
          <RouterLink :to="s.to" class="group flex items-center gap-4 rounded-2xl border px-4 py-4 transition"
            :class="s === current ? 'border-brand-500/40 bg-brand-50' : 'border-transparent hover:bg-hover'">
            <span class="grid size-9 shrink-0 place-items-center rounded-full font-bold"
              :class="s.done ? 'bg-emerald-500 text-white' : s === current ? 'bg-brand-600 text-white' : 'bg-sunken text-fg2'">
              <Check v-if="s.done" class="size-5" /><template v-else>{{ i + 1 }}</template>
            </span>
            <span class="min-w-0 flex-1">
              <span class="block text-lg font-bold" :class="s.done ? 'text-fg2 line-through' : ''">{{ s.title }}</span>
              <span class="block truncate text-fg2">{{ s.sub }}</span>
            </span>
            <span class="shrink-0 font-semibold" :class="s === current ? 'text-brand-700' : 'text-fg2'">{{ s.done ? 'Xong' : `${s.minutes} phút` }}</span>
          </RouterLink>
        </li>
      </ol>

      <RouterLink to="/try" class="mt-5 flex items-center gap-2 border-t border-border pt-5 text-fg2 hover:text-fg">
        <Zap class="size-4 text-brand-600" /> Chỉ có 5 phút? <b class="text-fg">Phản xạ nhanh 5 câu Part 5</b>
        <ArrowRight class="ml-auto size-4" />
      </RouterLink>
    </section>

    <div class="space-y-6">
      <!-- Nhịp học tuần này -->
      <section class="panel p-6">
        <div class="flex items-start justify-between">
          <div>
            <p class="font-bold">Nhịp học tuần này</p>
            <p class="text-lg text-fg2">{{ stats?.streak ? `Chuỗi ${stats.streak} ngày liên tiếp` : 'Bắt đầu chuỗi học' }}</p>
          </div>
          <span class="flex items-center gap-1 rounded-full bg-orange-50 px-3 py-1 text-sm font-bold text-accent-dark"><Flame class="size-4" />{{ stats?.streak ?? 0 }}</span>
        </div>
        <div class="mt-5 grid grid-cols-7 gap-1 text-center">
          <div v-for="d in week" :key="d.key">
            <span class="mx-auto grid size-10 place-items-center rounded-full border-2 transition"
              :class="d.active ? 'border-brand-600 bg-brand-600 text-white' : d.today ? 'border-brand-600 bg-brand-50' : 'border-transparent bg-sunken'">
              <Check v-if="d.active" class="size-4" />
            </span>
            <span class="mt-1.5 block text-sm" :class="d.today ? 'font-bold text-brand-700' : 'text-fg2'">{{ d.label }}</span>
          </div>
        </div>
      </section>

      <!-- Ngày thi / mục tiêu -->
      <section class="relative overflow-hidden rounded-3xl border border-border bg-gradient-to-br from-brand-50 to-white p-6">
        <div class="flex gap-4">
          <div class="stamp h-20 w-24 shrink-0 rotate-[-3deg]"><img :src="SCENES.summit.img" alt="" class="size-full rounded-sm object-cover" /></div>
          <div>
            <p class="eyebrow">Đích đến</p>
            <p class="text-xl font-bold">{{ auth.user?.target_score ? `TOEIC ${auth.user.target_score}+` : 'Chọn điểm mục tiêu' }}</p>
            <p class="text-fg2">
              <template v-if="examDays !== null">Thi ngày {{ auth.user!.exam_date!.split('-').reverse().join('/') }} · còn {{ examDays }} ngày</template>
              <template v-else>Đặt ngày thi để có đếm ngược</template>
            </p>
          </div>
        </div>
        <RouterLink to="/tai-khoan" class="mt-4 inline-flex items-center gap-1 font-semibold text-brand-700">Chỉnh mục tiêu <ArrowRight class="size-4" /></RouterLink>
      </section>

      <PostcardRow to="/hoc/so-tay" :img="SCENES.muiDien.img" title="Sổ tay câu sai" subtitle="Làm lại câu sai, hẹn mai ôn tiếp" tone="mint" />
    </div>
  </div>

  <!-- Tiến độ -->
  <div class="mt-10 mb-4 flex items-center justify-between">
    <h2 class="text-2xl font-bold">Tiến độ của bạn</h2>
    <RouterLink to="/tien-do" class="flex items-center gap-1 font-semibold text-brand-700">Thống kê chi tiết <ArrowRight class="size-4" /></RouterLink>
  </div>
  <div v-if="auth.isLoggedIn" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div v-for="t in [
      { icon: Flame, label: 'Chuỗi ngày học', value: stats?.streak ?? 0, unit: 'ngày' },
      { icon: BookOpen, label: 'Từ đã thuộc', value: stats?.words_known ?? 0, unit: `/ ${stats?.words_total ?? 0}` },
      { icon: Award, label: 'Tỉ lệ đúng', value: accuracyText, unit: `${stats?.questions_answered ?? 0} câu` },
      { icon: Trophy, label: 'Điểm cao nhất', value: stats?.best_score ?? '—', unit: '/ 990' },
    ]" :key="t.label" class="panel p-6">
      <component :is="t.icon" class="size-6 text-brand-600" />
      <p class="mt-3 text-fg2">{{ t.label }}</p>
      <p class="text-3xl font-extrabold">{{ t.value }} <span class="text-base font-semibold text-fg2">{{ t.unit }}</span></p>
    </div>
  </div>
  <div v-else class="panel flex flex-wrap items-center justify-between gap-4 p-6">
    <p class="text-fg2">Đăng nhập để lưu chuỗi ngày học, từ đã thuộc và điểm các lần thi.</p>
    <RouterLink to="/register" class="btn-teal">Tạo tài khoản miễn phí</RouterLink>
  </div>
</template>
