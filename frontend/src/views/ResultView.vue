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
  <div class="container-page max-w-4xl py-10">
    <LoadingState :loading="loading" :error="error">
      <template v-if="attempt">
        <p class="text-sm text-muted">Kết quả · {{ attempt.test?.title }}</p>

        <!-- Tổng quan điểm -->
        <div class="mt-4 grid gap-4 md:grid-cols-3">
          <div class="card p-6 md:col-span-1">
            <p class="text-sm text-muted">Số câu đúng</p>
            <p class="text-5xl font-extrabold text-brand-600">{{ attempt.correct_count }}<span class="text-2xl text-muted">/{{ attempt.total_questions }}</span></p>
            <p class="mt-1 text-sm text-muted">{{ accuracy }}% · {{ minutes }} phút</p>
          </div>
          <div class="card p-6">
            <p class="text-sm text-muted">Reading ước tính</p>
            <p class="text-5xl font-extrabold">{{ attempt.reading_score ?? '—' }}</p>
            <p class="mt-1 text-sm text-muted">thang 5–495</p>
          </div>
          <div class="card p-6">
            <p class="text-sm text-muted">{{ attempt.total_score ? 'Tổng điểm' : 'Listening ước tính' }}</p>
            <p class="text-5xl font-extrabold">{{ attempt.total_score ?? attempt.listening_score ?? '—' }}</p>
            <p class="mt-1 text-sm text-muted">{{ attempt.total_score ? `Listening ${attempt.listening_score} + Reading ${attempt.reading_score}` : 'đề không có phần nghe' }}</p>
          </div>
        </div>

        <!-- Theo dạng câu -->
        <div class="card mt-4 p-6">
          <p class="mb-4 font-semibold">Theo dạng câu</p>
          <div class="space-y-3">
            <div v-for="c in byCategory" :key="c.name">
              <div class="mb-1 flex justify-between text-sm"><span>{{ c.name }}</span><span class="text-muted">{{ c.correct }}/{{ c.total }}</span></div>
              <div class="h-2 rounded-full bg-cream"><div class="h-2 rounded-full" :class="c.pct >= 70 ? 'bg-emerald-500' : c.pct >= 40 ? 'bg-accent' : 'bg-rose-400'" :style="{ width: `${c.pct}%` }" /></div>
            </div>
          </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-3">
          <RouterLink :to="`/thi/${attempt.test?.slug}`" class="btn-primary">Làm lại đề này</RouterLink>
          <RouterLink to="/tien-do" class="btn-outline">Xem tiến độ</RouterLink>
        </div>

        <!-- Xem lại từng câu -->
        <div class="mt-10 flex flex-wrap items-center justify-between gap-3">
          <h2 class="text-xl font-bold">Xem lại bài làm</h2>
          <div class="flex gap-1 rounded-xl bg-white p-1 text-sm">
            <button v-for="f in [{ k: 'all', l: 'Tất cả' }, { k: 'wrong', l: 'Câu sai' }, { k: 'blank', l: 'Bỏ trống' }] as const" :key="f.k"
              class="rounded-lg px-3 py-1.5" :class="filter === f.k ? 'bg-brand-600 text-white' : 'text-muted'" @click="filter = f.k">{{ f.l }}</button>
          </div>
        </div>
        <div class="mt-4 space-y-4">
          <template v-for="({ q, n }, k) in shown" :key="q.id">
          <GroupBlock v-if="q.group && shown[k - 1]?.q.group?.id !== q.group.id" :group="q.group" :range="groupRanges[q.group.id]" />
          <div class="card space-y-4 p-6">
            <div class="flex items-center gap-2">
              <span class="font-semibold">Câu {{ n }}</span>
              <span class="chip">{{ q.category }}</span>
              <span class="ml-auto text-sm font-semibold" :class="q.selected === q.answer ? 'text-emerald-600' : 'text-rose-600'">
                {{ q.selected === q.answer ? 'Đúng' : q.selected ? `Sai (chọn ${q.selected})` : 'Bỏ trống' }}
              </span>
            </div>
            <img v-if="q.image_url" :src="q.image_url" alt="" class="max-h-72 rounded-xl border border-line" />
            <audio v-if="q.audio_url" :src="q.audio_url" controls class="w-full" />
            <StemText v-if="q.stem" :text="q.stem" />
            <ChoiceList :choices="q.choices" :selected="q.selected" :answer="q.answer" />
            <ExplanationBox :question="q" />
          </div>
          </template>
          <p v-if="!shown.length" class="py-8 text-center text-muted">Không có câu nào.</p>
        </div>
      </template>
    </LoadingState>
  </div>
</template>
