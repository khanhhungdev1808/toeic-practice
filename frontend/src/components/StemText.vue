<script setup lang="ts">
import { computed } from 'vue'

/** Hiển thị câu hỏi, làm nổi bật chỗ trống "____" */
const props = defineProps<{ text: string | null }>()
const parts = computed(() => (props.text ?? '').split(/_{3,}/))
</script>

<template>
  <p class="text-xl leading-relaxed font-semibold">
    <template v-for="(p, i) in parts" :key="i">
      {{ p }}<span v-if="i < parts.length - 1" class="mx-1 inline-block min-w-16 border-b-2 border-accent align-baseline">&nbsp;</span>
    </template>
  </p>
</template>
