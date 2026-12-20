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
  return 'border-line bg-white hover:border-brand-500'
}
</script>

<template>
  <div class="grid gap-2 sm:grid-cols-2">
    <button
      v-for="c in choices" :key="c.label" type="button"
      class="flex items-center gap-3 rounded-xl border px-4 py-3 text-left transition"
      :class="classes(c.label)"
      :disabled="disabled || !!answer"
      :aria-pressed="c.label === selected"
      @click="emit('select', c.label)"
    >
      <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-cream text-sm font-bold">{{ c.label }}</span>
      <span>{{ c.text ?? '(nghe đáp án)' }}</span>
    </button>
  </div>
</template>
