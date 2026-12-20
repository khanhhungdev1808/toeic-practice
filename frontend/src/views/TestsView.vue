<script setup lang="ts">
import { ArrowRight, ChevronDown, FileSearch, Search, Trophy, Zap } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Attempt, Test } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import SceneHero from '@/components/ui/SceneHero.vue'
import { useAsync } from '@/composables/useAsync'
import { timeAgo } from '@/lib/daily'
import { SCENES } from '@/lib/places'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const tests = ref<Test[]>([])
const recent = ref<Attempt[]>([])
const source = ref('all')
const search = ref('')
const status = ref<'all' | 'new' | 'doing' | 'done'>('all')

const { loading, error, run } = useAsync(async () => {
  tests.value = (await api.get('/tests')).data.data
  if (auth.isLoggedIn) recent.value = (await api.get('/attempts')).data.data.slice(0, 3)
})
onMounted(run)

/** Nguồn đề suy ra từ slug: tm-... (TOEICMaster), ets-... (ETS), còn lại là đề luyện tự soạn */
const SOURCES = [
  { key: 'tm', label: 'TOEICMaster', test: (s: string) => s.startsWith('tm-') },
  { key: 'ets', label: 'ETS mẫu', test: (s: string) => s.startsWith('ets') },
  { key: 'own', label: 'Đề luyện', test: (s: string) => !s.startsWith('tm-') && !s.startsWith('ets') },
]
const sourceOf = (t: Test) => SOURCES.find((s) => s.test(t.slug))!
const number = (t: Test) => Number(t.title.match(/(\d+)\s*$/)?.[1] ?? t.title.match(/\d+/)?.[0] ?? 0) || null
const state = (t: Test) => (t.in_progress ? 'doing' : t.attempts_count ? 'done' : 'new')
const plain = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase()

const filtered = computed(() => tests.value.filter((t) =>
  (source.value === 'all' || sourceOf(t).key === source.value)
  && (status.value === 'all' || state(t) === status.value)
  && (!search.value || plain(t.title).includes(plain(search.value)))))
const groups = computed(() => SOURCES.map((s) => ({ ...s, items: filtered.value.filter((t) => sourceOf(t).key === s.key) })).filter((g) => g.items.length))
const doneCount = computed(() => tests.value.filter((t) => t.attempts_count).length)
const fullTests = computed(() => tests.value.filter((t) => (t.questions_count ?? 0) >= 200))
/** Đề nên làm tiếp: đang làm dở, nếu không thì đề full đầu tiên chưa làm */
const nextTest = computed(() => tests.value.find((t) => t.in_progress) ?? fullTests.value.find((t) => !t.attempts_count) ?? fullTests.value[0] ?? tests.value[0])
</script>

<template>
  <div class="mb-6 flex items-center justify-between gap-3">
    <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">Đề thi</h1>
  </div>

  <SceneHero variant="postcard" :img="SCENES.khueVan.img" place="Khuê Văn Các" min-h="290px">
    <span class="mb-4 inline-flex w-fit items-center gap-1.5 rounded-full border border-brand-500/40 bg-brand-50 px-3 py-1 font-bold text-brand-700">
      <Zap class="size-4" /> {{ tests.length }} đề · chấm điểm ngay
    </span>
    <h2 class="text-4xl font-extrabold tracking-tight md:text-5xl">Thi thử TOEIC <span class="text-brand-600">120 phút</span></h2>
    <p class="mt-3 text-lg text-fg2">Nghe 45 phút · Đọc 75 phút. Xem điểm và lời giải sau khi nộp.</p>
    <div class="mt-6 flex flex-wrap gap-3">
      <RouterLink v-if="nextTest" :to="`/de-thi/${nextTest.slug}`" class="btn-teal">{{ nextTest.in_progress ? 'Làm tiếp đề dở' : 'Full test 200 câu' }} <ArrowRight class="size-5" /></RouterLink>
      <RouterLink to="/luyen-tap" class="btn-ghost">Luyện từng Part</RouterLink>
    </div>
    <template #corner>
      <RouterLink to="/try" class="flex items-center gap-1.5 rounded-full bg-teal-deep px-4 py-2 font-bold text-white shadow-lg">Thử 5 câu <ChevronDown class="size-4" /></RouterLink>
    </template>
  </SceneHero>

  <!-- Kết quả gần đây của chính mình -->
  <section v-if="recent.length" class="panel mt-6 p-5">
    <p class="mb-3 flex items-center gap-2 font-bold"><Trophy class="size-5 text-brand-600" /> Kết quả thi thử gần đây của bạn</p>
    <div class="grid gap-3 md:grid-cols-3">
      <RouterLink v-for="a in recent" :key="a.id" :to="`/ket-qua/${a.id}`" class="rounded-2xl border border-border bg-app/60 p-4 hover:border-brand-500">
        <div class="flex items-center justify-between">
          <p class="truncate font-bold">{{ a.test?.title }}</p>
          <p class="shrink-0 font-bold text-brand-700">
            <template v-if="a.total_score">{{ a.total_score }}<span class="font-normal text-fg2">/990</span></template>
            <template v-else>{{ a.correct_count }}<span class="font-normal text-fg2">/{{ a.total_questions }}</span></template>
          </p>
        </div>
        <p class="mt-1 text-sm text-fg2">{{ timeAgo(a.submitted_at!) }}</p>
      </RouterLink>
    </div>
  </section>

  <div class="mt-8 mb-4 flex flex-wrap items-center gap-3">
    <h2 class="text-2xl font-bold">Chọn đề thi</h2>
    <span v-if="auth.isLoggedIn" class="text-fg2">{{ doneCount }}/{{ tests.length }} đề đã làm</span>
  </div>
  <div class="flex gap-2 overflow-x-auto pb-2">
    <button v-for="s in [{ key: 'all', label: 'Tất cả' }, ...SOURCES]" :key="s.key"
      class="shrink-0 rounded-full border px-5 py-2.5 font-semibold transition"
      :class="source === s.key ? 'border-brand-600 bg-brand-600 text-white' : 'border-border bg-white hover:border-brand-500'" @click="source = s.key">
      {{ s.label }} <span class="ml-1 opacity-70">{{ s.key === 'all' ? tests.length : tests.filter((t) => sourceOf(t).key === s.key).length }}</span>
    </button>
  </div>
  <div class="mt-3 flex flex-wrap justify-between gap-3">
    <label class="flex w-full max-w-md items-center gap-3 rounded-2xl border border-border bg-white px-4">
      <Search class="size-5 text-fg2" /><input v-model="search" class="w-full bg-transparent py-3 outline-none" placeholder="Tìm theo số đề, tên đề..." />
    </label>
    <select v-model="status" class="field !w-auto font-semibold">
      <option value="all">Trạng thái: tất cả</option>
      <option value="new">Chưa làm</option>
      <option value="doing">Đang làm dở</option>
      <option value="done">Đã làm</option>
    </select>
  </div>

  <LoadingState :loading="loading" :error="error">
    <section v-for="g in groups" :key="g.key" class="mt-6">
      <p class="mb-3 text-lg font-bold">{{ g.label }} <span class="font-normal text-fg2">{{ g.items.length }} đề</span></p>
      <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
        <div v-for="t in g.items" :key="t.id" class="group overflow-hidden rounded-3xl border bg-white transition hover:shadow-[var(--shadow-soft)]"
          :class="state(t) === 'doing' ? 'border-brand-500' : 'border-border hover:border-brand-500/60'">
          <div class="p-5">
            <div class="flex gap-4">
              <span class="grid size-14 shrink-0 place-items-center rounded-2xl text-xl font-extrabold"
                :class="state(t) === 'doing' ? 'bg-amber-100 text-accent-dark' : state(t) === 'done' ? 'bg-emerald-100 text-emerald-700' : 'bg-brand-50 text-brand-700'">
                {{ number(t) ?? '#' }}
              </span>
              <div class="min-w-0">
                <p class="truncate text-lg font-bold">{{ t.title }}</p>
                <p class="text-fg2">{{ t.questions_count }} câu · {{ t.duration_minutes }}p<template v-if="t.attempts_count"> · {{ t.attempts_count }} lượt</template></p>
                <span class="mt-2 inline-block rounded-lg border px-2.5 py-0.5 text-sm font-semibold"
                  :class="state(t) === 'doing' ? 'border-brand-500/40 bg-brand-50 text-brand-700' : state(t) === 'done' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-border text-fg2'">
                  {{ state(t) === 'doing' ? 'Đang làm dở' : state(t) === 'done' ? (t.best_score ? `Cao nhất ${t.best_score}` : 'Đã làm') : 'Chưa làm' }}
                </span>
              </div>
            </div>
            <RouterLink :to="state(t) === 'doing' ? `/thi/${t.slug}` : `/de-thi/${t.slug}`"
              class="mt-4 flex items-center justify-center gap-2 rounded-2xl py-3 font-bold transition"
              :class="state(t) === 'doing' ? 'bg-brand-600 text-white hover:bg-brand-700' : 'bg-brand-50 text-brand-700 group-hover:bg-brand-600 group-hover:text-white'">
              {{ state(t) === 'doing' ? 'Làm tiếp' : state(t) === 'done' ? 'Làm lại' : 'Làm đề' }} <ArrowRight class="size-4" />
            </RouterLink>
          </div>
          <RouterLink :to="`/de-thi/${t.slug}`" class="flex items-center justify-center gap-2 border-t border-border bg-app/60 py-3 text-fg2 hover:text-fg">
            <FileSearch class="size-4" /> Cấu trúc đề & lịch sử
          </RouterLink>
        </div>
      </div>
    </section>
    <p v-if="!groups.length" class="py-16 text-center text-fg2">Không có đề nào khớp bộ lọc.</p>
  </LoadingState>
</template>
