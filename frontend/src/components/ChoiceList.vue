<script setup lang="ts">
import type { Choice } from '@/api/types'

/**
 * Danh sách lựa chọn A-D.
 * - Đang làm bài: chỉ tô màu lựa chọn đang chọn.
 * - Xem đáp án (answer có giá trị): tô xanh đáp án đúng, đỏ nếu chọn sai.
 */
const props = defineProps<{
  choices: Choice[]
  selected?: string | null
  answer?: string | null
  disabled?: boolean
}>()
const emit = defineEmits<{ select: [label: string] }>()

function classes(label: string) {
  const reveal = !!props.answer
  if (reveal && label === props.answer) return 'border-emerald-500 bg-emerald-50'
  if (reveal && label === props.selected) return 'border-rose-400 bg-rose-50'
  if (label === props.selected) return 'border-brand-600 bg-brand-50 ring-2 ring-brand-100'
  return 'border-border bg-surface hover:border-brand-500 hover:bg-brand-50/40'
}
</script>

<template>
  <div class="grid gap-2 sm:grid-cols-2">
    <button
      v-for="c in choices" :key="c.label" type="button"
      class="flex items-center gap-3 rounded-2xl border px-4 py-3.5 text-left text-[1.05rem] transition"
      :class="classes(c.label)"
      :disabled="disabled || !!answer"
      :aria-pressed="c.label === selected"
      @click="emit('select', c.label)"
    >
      <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-sunken text-sm font-bold">{{ c.label }}</span>
      <span>{{ c.text ?? '(nghe đáp án)' }}</span>
    </button>
  </div>
</template>
