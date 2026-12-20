<script setup lang="ts">
/** Logo: con dấu bưu điện tròn có chữ T, hợp với chủ đề "hành trình qua các trạm" */
defineProps<{ compact?: boolean; subtitle?: string }>()
</script>

<template>
  <RouterLink to="/" class="flex items-center gap-3">
    <svg viewBox="0 0 48 48" class="size-11 shrink-0" aria-hidden="true">
      <circle cx="24" cy="24" r="22" fill="#fcd88a" />
      <circle cx="24" cy="24" r="17.5" fill="#0f766e" />
      <circle cx="24" cy="24" r="20" fill="none" stroke="#0f766e" stroke-width="1.4" stroke-dasharray="2.4 2.2" />
      <path d="M16 17h16v4h-6v13h-4V21h-6z" fill="#fff" />
      <circle cx="33" cy="31" r="3" fill="#f59e0b" />
    </svg>
    <span v-if="!compact" class="leading-tight">
      <span class="block text-[1.35rem] font-extrabold tracking-tight text-fg">TOEIC Practice</span>
      <span class="block text-sm text-fg2">{{ subtitle ?? 'Luyện thi Nghe – Đọc' }}</span>
    </span>
  </RouterLink>
</template>
