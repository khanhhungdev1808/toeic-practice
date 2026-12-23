<script setup lang="ts">
defineProps<{ label: string; value: number; note?: string }>()
</script>

<template>
  <div class="panel p-5">
    <p class="text-sm text-fg2">{{ label }}</p>
    <p class="mt-1 text-3xl font-extrabold">{{ value }}</p>
    <p v-if="note" class="mt-1 text-xs text-fg2">{{ note }}</p>
  </div>
</template>
