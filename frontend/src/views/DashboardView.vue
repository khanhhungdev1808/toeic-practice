<script setup lang="ts">
import { ArrowRight, BarChart3, BookOpen, Check, Flame, History, Route, Target } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Attempt, Stats } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import PostcardRow from '@/components/ui/PostcardRow.vue'
import SceneHero from '@/components/ui/SceneHero.vue'
import { useAsync } from '@/composables/useAsync'
import { catLabel } from '@/lib/categories'
import { currentWeek, todayKey, weekdayShort } from '@/lib/daily'
import { SCENES } from '@/lib/places'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const stats = ref<Stats | null>(null)
const history = ref<Attempt[]>([])
const tab = ref<'stats' | 'history'>('stats')

const { loading, error, run } = useAsync(async () => {
  const [s, h] = await Promise.all([api.get('/me/stats'), api.get('/attempts')])
  stats.value = s.data
  history.value = h.data.data
})
onMounted(run)

/**
 * Điểm dự đoán: ưu tiên điểm full test gần nhất. Chưa làm full test thì ước lượng thô
 * từ tỉ lệ đúng (cần ít nhất 50 câu để đỡ sai lệch).
 */
const predicted = computed(() => {
  const s = stats.value
  if (!s) return null
  if (s.latest_score) return { score: s.latest_score, note: 'theo đề full gần nhất' }
  if (s.questions_answered >= 50 && s.accuracy !== null) return { score: Math.round((10 + s.accuracy * 9.8) / 5) * 5, note: `ước lượng từ ${s.questions_answered} câu đã làm` }
  return null
})
const target = computed(() => auth.user?.target_score ?? null)
const week = computed(() => currentWeek().map((d) => ({ label: weekdayShort(d), active: stats.value?.activity_days.includes(todayKey(d)), today: todayKey(d) === todayKey() })))
const unlearned = computed(() => (stats.value ? stats.value.words_total - stats.value.words_known - stats.value.words_learning : 0))
const fmt = (d: string) => new Date(d).toLocaleString('vi-VN', { dateStyle: 'short', timeStyle: 'short' })
const weakest = computed(() => stats.value?.by_category.filter((c) => c.total >= 3).slice(0, 8) ?? [])
</script>

<template>
  <nav class="-mx-1 mb-7 flex gap-1 border-b border-border px-1">
    <button v-for="t in [{ k: 'stats', l: 'Thống kê', i: BarChart3 }, { k: 'history', l: 'Lịch sử làm bài', i: History }] as const" :key="t.k"
      class="-mb-px flex items-center gap-2 border-b-[3px] px-4 py-3 text-[1.05rem]"
      :class="tab === t.k ? 'border-brand-600 bg-brand-50/60 font-bold text-brand-700' : 'border-transparent text-fg2 hover:text-fg'" @click="tab = t.k">
      <component :is="t.i" class="size-[18px]" />{{ t.l }}
    </button>
    <RouterLink to="/hom-nay" class="-mb-px flex items-center gap-2 border-b-[3px] border-transparent px-4 py-3 text-[1.05rem] text-fg2 hover:text-fg"><Route class="size-[18px]" />Lộ trình hôm nay</RouterLink>
  </nav>

  <LoadingState :loading="loading" :error="error">
    <template v-if="stats && tab === 'stats'">
      <SceneHero :img="SCENES.daLat.img" badge="GA ĐÀ LẠT" min-h="250px" img-pos="60% 40%">
        <p class="eyebrow mb-3 flex items-center gap-2"><span class="airmail inline-block h-2.5 w-8 rounded-sm" /> Hành trình TOEIC</p>
        <template v-if="predicted">
          <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">Dự đoán: <span class="text-brand-600">{{ predicted.score }}</span> điểm</h1>
          <p class="mt-2 text-lg text-fg2">{{ predicted.note }}<template v-if="target"> · mục tiêu {{ target }}+ (<b :class="predicted.score >= target ? 'text-emerald-600' : 'text-accent-dark'">{{ predicted.score >= target ? 'đã đạt' : `còn ${target - predicted.score} điểm` }}</b>)</template></p>
        </template>
        <template v-else>
          <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">Chưa đủ dữ liệu để dự đoán điểm</h1>
          <p class="mt-2 text-lg text-fg2">Làm một đề full hoặc luyện ít nhất 50 câu để có điểm dự đoán.</p>
          <RouterLink to="/de-thi" class="btn-teal mt-5 w-fit">Làm đề thi thử <ArrowRight class="size-5" /></RouterLink>
        </template>
      </SceneHero>

      <PostcardRow class="mt-6" to="/hoc/so-tay" :img="SCENES.muiDien.img" title="Sổ tay câu sai" subtitle="Làm lại các câu từng sai, sửa lỗi trước ngày thi" />

      <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="panel p-6 sm:p-7">
          <div class="flex items-center gap-4">
            <Flame class="size-8 text-accent" />
            <div><p class="text-3xl font-extrabold">{{ stats.streak }} <span class="text-lg font-semibold text-fg2">ngày liên tiếp</span></p>
              <p class="text-fg2">{{ stats.streak ? 'Giữ chuỗi bằng 1 bài ngắn mỗi ngày' : 'Học 1 bài ngắn hôm nay để thắp ô đầu tiên' }}</p></div>
          </div>
          <div class="mt-5 grid grid-cols-7 gap-1 text-center">
            <div v-for="d in week" :key="d.label">
              <span class="mx-auto grid size-10 place-items-center rounded-full border-2" :class="d.active ? 'border-brand-600 bg-brand-600 text-white' : d.today ? 'border-brand-600' : 'border-transparent bg-sunken'"><Check v-if="d.active" class="size-4" /></span>
              <span class="mt-1 block text-sm" :class="d.today ? 'font-bold text-brand-700' : 'text-fg2'">{{ d.label }}</span>
            </div>
          </div>
          <p class="mt-4 text-sm text-fg2">{{ stats.activity_days.length }} ngày có học trong 60 ngày qua</p>
        </section>

        <section class="panel p-6 sm:p-7">
          <p class="flex items-center gap-2 text-xl font-bold"><BookOpen class="size-6 text-brand-600" /> Tiến độ từ vựng</p>
          <div class="mt-5 grid grid-cols-3 gap-4">
            <div><i class="block h-2 w-5 rounded bg-brand-600" /><p class="mt-2 text-3xl font-extrabold">{{ stats.words_known }}</p><p class="text-fg2">Đã thuộc</p></div>
            <div><i class="block h-2 w-5 rounded bg-accent" /><p class="mt-2 text-3xl font-extrabold">{{ stats.words_learning }}</p><p class="text-fg2">Đang học</p></div>
            <div><i class="block h-2 w-5 rounded bg-border" /><p class="mt-2 text-3xl font-extrabold">{{ unlearned }}</p><p class="text-fg2">Chưa học</p></div>
          </div>
          <div class="mt-5 flex h-3 overflow-hidden rounded-full bg-sunken">
            <div class="bg-brand-600" :style="{ width: `${(100 * stats.words_known) / (stats.words_total || 1)}%` }" />
            <div class="bg-accent" :style="{ width: `${(100 * stats.words_learning) / (stats.words_total || 1)}%` }" />
          </div>
          <RouterLink to="/hoc" class="mt-4 inline-flex items-center gap-1 font-semibold text-brand-700">Học từ vựng hôm nay <ArrowRight class="size-4" /></RouterLink>
        </section>

        <section class="panel p-6 sm:p-7">
          <p class="flex items-center gap-2 text-xl font-bold"><Target class="size-6 text-brand-600" /> Dạng câu cần củng cố</p>
          <p class="text-fg2">Tỉ lệ đúng thấp nhất ở trên · {{ stats.questions_answered }} câu đã làm · đúng {{ stats.accuracy ?? '—' }}%</p>
          <div v-if="weakest.length" class="mt-5 space-y-3.5">
            <RouterLink v-for="c in weakest" :key="`${c.part}-${c.category}`" :to="{ path: `/luyen-tap/part/${c.part}`, query: { category: c.category } }" class="group block">
              <div class="mb-1 flex justify-between"><span class="group-hover:text-brand-700"><b>P{{ c.part }}</b> · {{ catLabel(c.category) }}</span><span class="text-fg2">{{ c.accuracy }}% · {{ c.correct }}/{{ c.total }}</span></div>
              <div class="h-2 rounded-full bg-sunken"><div class="h-2 rounded-full" :class="c.accuracy >= 80 ? 'bg-emerald-500' : c.accuracy >= 60 ? 'bg-accent' : 'bg-rose-400'" :style="{ width: `${c.accuracy}%` }" /></div>
            </RouterLink>
          </div>
          <p v-else class="mt-5 rounded-2xl bg-app p-4 text-fg2">Làm một đề để biết dạng câu nào bạn hay sai.</p>
        </section>

        <section class="panel p-6 sm:p-7">
          <p class="flex items-center gap-2 text-xl font-bold"><BarChart3 class="size-6 text-brand-600" /> Tỉ lệ đúng các lượt gần đây</p>
          <div v-if="stats.recent.length" class="mt-6 flex h-52 items-end gap-2 border-b border-border">
            <RouterLink v-for="r in stats.recent" :key="r.id" :to="`/ket-qua/${r.id}`" class="group flex h-full flex-1 flex-col items-center justify-end gap-1" :title="`${r.test}: ${r.accuracy}%`">
              <span class="text-xs font-bold text-fg2 group-hover:text-brand-700">{{ r.accuracy }}%</span>
              <div class="w-full max-w-12 rounded-t-xl bg-brand-500 group-hover:bg-brand-700" :style="{ height: `${Math.max(4, r.accuracy)}%` }" />
            </RouterLink>
          </div>
          <p v-else class="mt-5 rounded-2xl bg-app p-4 text-fg2">Chưa có lượt thi nào.</p>
        </section>
      </div>
    </template>

    <!-- Lịch sử -->
    <template v-else-if="tab === 'history'">
      <div v-if="history.length" class="panel overflow-x-auto">
        <table class="w-full text-left">
          <thead class="border-b border-border bg-app text-fg2"><tr><th class="px-5 py-4">Đề</th><th class="px-5 py-4">Ngày làm</th><th class="px-5 py-4">Đúng</th><th class="px-5 py-4">Nghe</th><th class="px-5 py-4">Đọc</th><th class="px-5 py-4">Tổng</th><th class="px-5 py-4" /></tr></thead>
          <tbody class="divide-y divide-border">
            <tr v-for="a in history" :key="a.id" class="hover:bg-hover">
              <td class="px-5 py-4 font-semibold">{{ a.test?.title }}</td>
              <td class="px-5 py-4 text-fg2">{{ fmt(a.submitted_at!) }}</td>
              <td class="px-5 py-4">{{ a.correct_count }}/{{ a.total_questions }}</td>
              <td class="px-5 py-4">{{ a.listening_score ?? '—' }}</td>
              <td class="px-5 py-4">{{ a.reading_score ?? '—' }}</td>
              <td class="px-5 py-4 font-bold text-brand-700">{{ a.total_score ?? '—' }}</td>
              <td class="px-5 py-4 text-right"><RouterLink :to="`/ket-qua/${a.id}`" class="font-semibold text-brand-700">Xem lại →</RouterLink></td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="panel p-10 text-center"><p class="mb-4 text-lg">Bạn chưa làm đề nào.</p><RouterLink to="/de-thi" class="btn-teal">Làm đề đầu tiên</RouterLink></div>
    </template>
  </LoadingState>
</template>
