<script setup lang="ts">
/** Biểu tượng con dấu chữ T (logo riêng của dự án), dùng trong sidebar và thanh trên điện thoại */
withDefaults(defineProps<{ size?: number }>(), { size: 40 })
</script>

<template>
  <svg :width="size" :height="size" viewBox="0 0 48 48" aria-hidden="true">
    <circle cx="24" cy="24" r="22" fill="#fcd88a" />
    <circle cx="24" cy="24" r="17.5" fill="#0f766e" />
    <circle cx="24" cy="24" r="20" fill="none" stroke="#0f766e" stroke-width="1.4" stroke-dasharray="2.4 2.2" />
    <path d="M16 17h16v4h-6v13h-4V21h-6z" fill="#fff" />
    <circle cx="33" cy="31" r="3" fill="#f59e0b" />
  </svg>
</template>
