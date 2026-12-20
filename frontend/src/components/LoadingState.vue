<script setup lang="ts">
defineProps<{ loading: boolean; error?: string | null }>()
</script>

<template>
  <div v-if="loading" class="py-16 text-center text-muted">Đang tải…</div>
  <div v-else-if="error" class="my-8 rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-700">{{ error }}</div>
  <slot v-else />
</template>
