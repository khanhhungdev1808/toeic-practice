<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Question, QuestionDetail } from '@/api/types'
import ChoiceList from '@/components/ChoiceList.vue'
import ExplanationBox from '@/components/ExplanationBox.vue'
import LoadingState from '@/components/LoadingState.vue'
import StemText from '@/components/StemText.vue'
import { useAsync } from '@/composables/useAsync'
import PracticeTabs from '@/components/PracticeTabs.vue'

/** Làm thử 5 câu Part 5, chấm ngay từng câu, không cần đăng nhập */
const questions = ref<Question[]>([])
const index = ref(0)
const results = ref<Record<number, { correct: boolean; selected: string; detail: QuestionDetail }>>({})

const { loading, error, run } = useAsync(async () => {
  const { data } = await api.get('/practice/daily')
  questions.value = data.data
  index.value = 0
  results.value = {}
})
onMounted(run)

const current = computed(() => questions.value[index.value])
const result = computed(() => (current.value ? results.value[current.value.id] : undefined))
const done = computed(() => questions.value.length > 0 && Object.keys(results.value).length === questions.value.length)
const score = computed(() => Object.values(results.value).filter((r) => r.correct).length)

async function choose(label: string) {
  if (!current.value || result.value) return
  const { data } = await api.post('/practice/check', { question_id: current.value.id, selected: label })
  results.value[current.value.id] = { correct: data.correct, selected: label, detail: data.question }
}
</script>

<template>
  <PracticeTabs />
  <div class="mx-auto max-w-3xl">
    <LoadingState :loading="loading" :error="error">
      <!-- Kết quả -->
      <div v-if="done && index >= questions.length" class="panel p-8 text-center">
        <p class="text-sm font-semibold text-fg2 uppercase">Hoàn thành</p>
        <p class="my-4 text-6xl font-extrabold text-brand-600">{{ score }}/{{ questions.length }}</p>
        <p class="mb-6 text-fg2">{{ score >= 4 ? 'Rất tốt! Thử một đề 30 câu có tính giờ nhé.' : 'Xem lại lời giải và luyện thêm dạng câu còn yếu.' }}</p>
        <div class="flex justify-center gap-3">
          <button class="btn-ghost" @click="run">Làm 5 câu khác</button>
          <RouterLink to="/de-thi" class="btn-teal">Làm đề có tính giờ</RouterLink>
        </div>
      </div>

      <div v-else-if="current" class="space-y-6">
        <!-- Thanh tiến độ 5 câu -->
        <div class="flex items-center justify-between">
          <p class="font-semibold">Câu {{ index + 1 }}/{{ questions.length }}</p>
          <div class="flex gap-1.5">
            <span v-for="(q, i) in questions" :key="q.id" class="h-2 w-10 rounded-full"
              :class="results[q.id] ? (results[q.id]!.correct ? 'bg-emerald-500' : 'bg-rose-400') : i === index ? 'bg-brand-600' : 'bg-line'" />
          </div>
        </div>

        <div class="panel space-y-5 p-6">
          <div class="flex gap-2"><span class="tag-teal">Part 5</span><span class="tag-teal">{{ current.category }}</span><span v-if="current.level" class="tag-teal">Mục tiêu {{ current.level }}+</span></div>
          <StemText :text="current.stem" />
          <ChoiceList :choices="current.choices" :selected="result?.selected" :answer="result?.detail.answer" @select="choose" />
          <template v-if="result">
            <p class="text-lg font-bold" :class="result.correct ? 'text-emerald-600' : 'text-rose-600'">{{ result.correct ? 'Chính xác!' : 'Chưa đúng' }}</p>
            <ExplanationBox :question="result.detail" />
            <button class="btn-teal w-full" @click="index++">{{ index + 1 < questions.length ? 'Câu tiếp theo →' : 'Xem kết quả' }}</button>
          </template>
        </div>
      </div>
    </LoadingState>
  </div>
</template>
