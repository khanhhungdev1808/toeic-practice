<script setup lang="ts">
defineProps<{ loading: boolean; error?: string | null }>()
</script>

<template>
  <div v-if="loading" class="grid place-items-center py-20 text-fg2"><span class="mb-3 size-8 animate-spin rounded-full border-4 border-brand-100 border-t-brand-600" />Đang tải…</div>
  <div v-else-if="error" class="my-8 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-700">{{ error }}</div>
  <slot v-else />
</template>
