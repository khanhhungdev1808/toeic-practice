<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api/client'
import type { Attempt, QuestionDetail } from '@/api/types'
import ChoiceList from '@/components/ChoiceList.vue'
import ExplanationBox from '@/components/ExplanationBox.vue'
import GroupBlock from '@/components/GroupBlock.vue'
import LoadingState from '@/components/LoadingState.vue'
import StemText from '@/components/StemText.vue'
import { useAsync } from '@/composables/useAsync'
import { catLabel } from '@/lib/categories'

const route = useRoute()
const attempt = ref<Attempt | null>(null)
const questions = ref<QuestionDetail[]>([])
const filter = ref<'all' | 'wrong' | 'blank'>('all')

const { loading, error, run } = useAsync(async () => {
  const { data } = await api.get(`/attempts/${route.params.id}`)
  attempt.value = data.attempt
  questions.value = data.questions
})
onMounted(run)

const accuracy = computed(() => attempt.value ? Math.round(100 * (attempt.value.correct_count ?? 0) / attempt.value.total_questions) : 0)
const minutes = computed(() => {
  if (!attempt.value?.submitted_at) return 0
  return Math.max(1, Math.round((+new Date(attempt.value.submitted_at) - +new Date(attempt.value.started_at)) / 60000))
})
/** "Câu 4–6" theo id nhóm */
const groupRanges = computed(() => {
  const map: Record<number, number[]> = {}
  questions.value.forEach((q, i) => { if (q.group) (map[q.group.id] ??= []).push(i + 1) })
  return Object.fromEntries(Object.entries(map).map(([id, n]) => [id, `Câu ${n[0]}–${n[n.length - 1]}`]))
})

const shown = computed(() => questions.value
  .map((q, i) => ({ q, n: i + 1 }))
  .filter(({ q }) => filter.value === 'all'
    || (filter.value === 'wrong' && q.selected && q.selected !== q.answer)
    || (filter.value === 'blank' && !q.selected)))

// Tỉ lệ đúng theo dạng câu trong lượt này
const byCategory = computed(() => {
  const map = new Map<string, { total: number; correct: number }>()
  for (const q of questions.value) {
    const key = q.category ?? 'Khác'
    const row = map.get(key) ?? { total: 0, correct: 0 }
    row.total++
    if (q.selected === q.answer) row.correct++
    map.set(key, row)
  }
  return [...map.entries()].map(([name, r]) => ({ name, ...r, pct: Math.round(100 * r.correct / r.total) }))
    .sort((a, b) => a.pct - b.pct)
})
</script>

<template>
  <div class="mx-auto max-w-5xl">
    <LoadingState :loading="loading" :error="error">
      <template v-if="attempt">
        <RouterLink to="/de-thi" class="mb-4 inline-flex items-center gap-1.5 font-semibold text-fg2 hover:text-fg">← Đề thi</RouterLink>

        <!-- Điểm -->
        <section class="relative overflow-hidden rounded-[2rem] bg-teal-deep text-white">
          <img src="/scenes/khue-van.svg" alt="" class="absolute inset-y-0 right-0 hidden h-full w-1/2 object-cover [mask-image:linear-gradient(to_right,transparent,#000_45%)] md:block" />
          <div class="relative p-8 sm:p-10">
            <p class="text-sm font-extrabold tracking-[.14em] text-gold uppercase">Kết quả · {{ attempt.test?.title }}</p>
            <p class="mt-3 text-7xl font-extrabold tracking-tight">{{ attempt.total_score ?? attempt.reading_score ?? attempt.listening_score ?? '—' }}<span class="text-3xl text-white/60">{{ attempt.total_score ? '/990' : '/495' }}</span></p>
            <p class="mt-1 text-lg text-white/80">{{ attempt.total_score ? 'Tổng điểm ước tính' : attempt.reading_score !== null ? 'Reading ước tính (đề không có phần nghe)' : 'Listening ước tính' }} · {{ minutes }} phút</p>
            <div class="mt-6 flex flex-wrap gap-3">
              <div class="rounded-2xl bg-white/10 px-5 py-3"><p class="text-sm text-white/70">Số câu đúng</p><p class="text-2xl font-extrabold">{{ attempt.correct_count }}/{{ attempt.total_questions }} <span class="text-base font-semibold text-white/70">{{ accuracy }}%</span></p></div>
              <div v-if="attempt.listening_score !== null" class="rounded-2xl bg-white/10 px-5 py-3"><p class="text-sm text-white/70">Listening</p><p class="text-2xl font-extrabold">{{ attempt.listening_score }}</p></div>
              <div v-if="attempt.reading_score !== null" class="rounded-2xl bg-white/10 px-5 py-3"><p class="text-sm text-white/70">Reading</p><p class="text-2xl font-extrabold">{{ attempt.reading_score }}</p></div>
            </div>
          </div>
        </section>

        <!-- Theo dạng câu -->
        <div class="panel mt-6 p-6 sm:p-7">
          <p class="mb-4 text-xl font-bold">Theo dạng câu <span class="text-base font-normal text-fg2">(yếu nhất ở trên)</span></p>
          <div class="grid gap-x-8 gap-y-3 md:grid-cols-2">
            <div v-for="c in byCategory" :key="c.name">
              <div class="mb-1 flex justify-between"><span>{{ catLabel(c.name) }}</span><span class="text-fg2">{{ c.correct }}/{{ c.total }}</span></div>
              <div class="h-2 rounded-full bg-sunken"><div class="h-2 rounded-full" :class="c.pct >= 70 ? 'bg-emerald-500' : c.pct >= 40 ? 'bg-accent' : 'bg-rose-400'" :style="{ width: `${c.pct}%` }" /></div>
            </div>
          </div>
        </div>

        <div class="mt-5 flex flex-wrap gap-3">
          <RouterLink :to="`/thi/${attempt.test?.slug}`" class="btn-teal">Làm lại đề này</RouterLink>
          <RouterLink to="/hoc/so-tay" class="btn-ghost">Ôn câu sai trong Sổ tay</RouterLink>
          <RouterLink to="/tien-do" class="btn-ghost">Xem tiến độ</RouterLink>
        </div>

        <!-- Xem lại từng câu -->
        <div class="mt-10 flex flex-wrap items-center justify-between gap-3">
          <h2 class="text-2xl font-bold">Xem lại bài làm</h2>
          <div class="flex gap-1 rounded-2xl border border-border bg-white p-1">
            <button v-for="f in [{ k: 'all', l: 'Tất cả' }, { k: 'wrong', l: 'Câu sai' }, { k: 'blank', l: 'Bỏ trống' }] as const" :key="f.k"
              class="rounded-xl px-4 py-2 font-semibold" :class="filter === f.k ? 'bg-brand-50 text-brand-700' : 'text-fg2'" @click="filter = f.k">{{ f.l }}</button>
          </div>
        </div>
        <div class="mt-4 space-y-4">
          <template v-for="({ q, n }, k) in shown" :key="q.id">
          <GroupBlock v-if="q.group && shown[k - 1]?.q.group?.id !== q.group.id" :group="q.group" :range="groupRanges[q.group.id]" />
          <div class="panel space-y-4 p-6">
            <div class="flex items-center gap-2">
              <span class="font-semibold">Câu {{ n }}</span>
              <span class="tag">{{ catLabel(q.category) }}</span>
              <span class="ml-auto text-sm font-semibold" :class="q.selected === q.answer ? 'text-emerald-600' : 'text-rose-600'">
                {{ q.selected === q.answer ? 'Đúng' : q.selected ? `Sai (chọn ${q.selected})` : 'Bỏ trống' }}
              </span>
            </div>
            <img v-if="q.image_url" :src="q.image_url" alt="" class="max-h-72 rounded-2xl border border-border" />
            <audio v-if="q.audio_url" :src="q.audio_url" controls class="w-full" />
            <StemText v-if="q.stem" :text="q.stem" />
            <ChoiceList :choices="q.choices" :selected="q.selected" :answer="q.answer" />
            <ExplanationBox :question="q" />
          </div>
          </template>
          <p v-if="!shown.length" class="py-8 text-center text-fg2">Không có câu nào.</p>
        </div>
      </template>
    </LoadingState>
  </div>
</template>
