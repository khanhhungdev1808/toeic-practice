<script setup lang="ts">
/** Icon nét 24x24 kiểu lucide; `d` là phần bên trong <svg> chép từ giao diện gốc (xem lib/tmIcons.ts) */
withDefaults(defineProps<{ d: string; size?: number; sw?: number }>(), { size: 16, sw: 2 })
</script>

<template>
  <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" :stroke-width="sw" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" v-html="d" />
</template>
