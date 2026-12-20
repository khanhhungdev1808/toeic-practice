<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Question } from '@/api/types'
import StemText from '@/components/StemText.vue'

/** Thẻ "làm thử 5 câu" ngay trên trang chủ: bấm đáp án là chấm luôn, không cần đăng nhập */
const questions = ref<Question[]>([])
const index = ref(0)
const picked = ref<string | null>(null)
const answer = ref<string | null>(null)
const correctCount = ref(0)
const finished = ref(false)

onMounted(async () => {
  try {
    const { data } = await api.get('/practice/daily')
    questions.value = data.data
  } catch {
    /* API chưa chạy thì để thẻ trống, trang chủ vẫn hiện bình thường */
  }
})

const current = computed(() => questions.value[index.value])

async function choose(label: string) {
  if (!current.value || picked.value) return
  picked.value = label
  const { data } = await api.post('/practice/check', { question_id: current.value.id, selected: label })
  answer.value = data.question.answer
  if (data.correct) correctCount.value++
}

function next() {
  if (index.value + 1 >= questions.value.length) {
    finished.value = true
    return
  }
  index.value++
  picked.value = null
  answer.value = null
}

function choiceClass(label: string) {
  if (!answer.value) return picked.value === label ? 'border-brand-500 bg-brand-50' : 'hover:border-brand-500 hover:bg-brand-50/60'
  if (label === answer.value) return 'border-emerald-500 bg-emerald-50 text-emerald-800'
  if (label === picked.value) return 'border-rose-400 bg-rose-50 text-rose-700'
  return 'opacity-60'
}
</script>

<template>
  <div class="airmail-card relative rounded-3xl bg-white p-6 shadow-[0_20px_60px_-20px_rgba(15,118,110,0.35)] md:p-7">
    <!-- con tem góc phải: chi tiết trang trí kiểu bưu thiếp -->
    <div class="absolute -top-6 right-6 hidden rotate-6 rounded-md border-4 border-white bg-white shadow-lg sm:block">
      <img src="/landing/junk-boat.svg" alt="" class="h-20 w-24 rounded-sm bg-gradient-to-b from-sky-200 to-teal-200 object-contain p-1" />
    </div>

    <template v-if="finished">
      <p class="text-sm font-semibold text-brand-700">Hoàn thành 5 câu</p>
      <p class="my-3 text-5xl font-extrabold text-brand-600">{{ correctCount }}/{{ questions.length }}</p>
      <p class="mb-5 text-muted">{{ correctCount >= 4 ? 'Rất tốt! Thử luôn một đề có tính giờ.' : 'Xem lời giải chi tiết để biết vì sao sai nhé.' }}</p>
      <div class="flex flex-wrap gap-3">
        <RouterLink to="/try" class="btn-primary">Xem lời giải chi tiết →</RouterLink>
        <RouterLink to="/de-thi" class="btn-outline">Làm đề thi thử</RouterLink>
      </div>
    </template>

    <template v-else-if="current">
      <p class="mb-4 flex items-center gap-2 text-sm font-semibold text-brand-700">
        <span class="grid size-7 place-items-center rounded-full bg-brand-50">✎</span>
        Câu {{ index + 1 }}/{{ questions.length }} · Part 5
      </p>
      <StemText :text="current.stem" class="mb-5 text-lg leading-relaxed" />
      <div class="grid gap-3 sm:grid-cols-2">
        <button
          v-for="c in current.choices" :key="c.label" type="button"
          class="flex items-center gap-3 rounded-2xl border border-line px-4 py-3 text-left transition" :class="choiceClass(c.label)"
          @click="choose(c.label)"
        >
          <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-cream text-sm font-bold">{{ c.label }}</span>
          <span>{{ c.text }}</span>
        </button>
      </div>
      <div v-if="answer" class="mt-4 flex items-center justify-between gap-3">
        <p class="font-semibold" :class="picked === answer ? 'text-emerald-600' : 'text-rose-600'">
          {{ picked === answer ? 'Chính xác!' : `Chưa đúng, đáp án là (${answer})` }}
        </p>
        <button class="btn-primary !py-2 text-sm" @click="next">{{ index + 1 < questions.length ? 'Câu tiếp →' : 'Xem kết quả' }}</button>
      </div>
    </template>

    <div v-else class="space-y-3">
      <div class="h-4 w-1/3 animate-pulse rounded bg-line" />
      <div class="h-6 w-full animate-pulse rounded bg-line" />
      <div class="grid grid-cols-2 gap-3"><div v-for="i in 4" :key="i" class="h-12 animate-pulse rounded-2xl bg-cream" /></div>
    </div>
  </div>
</template>

<style scoped>
/* Viền sọc xanh đỏ như phong bì thư máy bay */
.airmail-card::before {
  content: '';
  position: absolute;
  inset: 0 1.5rem auto;
  height: 6px;
  border-radius: 0 0 6px 6px;
  background: repeating-linear-gradient(90deg, #0f766e 0 22px, transparent 22px 30px, #e4572e 30px 52px, transparent 52px 60px);
}
</style>
