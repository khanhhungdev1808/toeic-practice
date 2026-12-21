<script setup lang="ts">
import type { QuestionDetail } from '@/api/types'

defineProps<{ question: QuestionDetail }>()
</script>

<template>
  <!-- whitespace-pre-line: giải thích nhập từ file có nhiều dòng (dịch từng đáp án, bẫy...) -->
  <div class="space-y-3 rounded-2xl border border-border bg-app p-5 text-[15px] leading-relaxed [&>p]:whitespace-pre-line">
    <p><span class="font-semibold text-emerald-700">Đáp án đúng: ({{ question.answer }})</span>
      {{ question.choices.find((c) => c.label === question.answer)?.text ?? '' }}</p>
    <details v-if="question.transcript" class="rounded-xl border border-border bg-surface px-3 py-2">
      <summary class="cursor-pointer font-semibold">Lời thoại (transcript)</summary>
      <p class="mt-1 whitespace-pre-line">{{ question.transcript }}</p>
    </details>
    <p v-if="question.translation"><span class="font-semibold">Dịch nghĩa:</span> {{ question.translation }}</p>
    <p v-if="question.explanation"><span class="font-semibold">Phân tích:</span> {{ question.explanation }}</p>
    <p v-if="question.tip" class="rounded-xl border-l-4 border-accent bg-amber-50 px-4 py-2.5">
      <span class="font-semibold">Mẹo giải nhanh:</span> {{ question.tip }}
    </p>
    <p v-if="question.vocabulary"><span class="font-semibold">Từ vựng:</span> {{ question.vocabulary }}</p>
  </div>
</template>
