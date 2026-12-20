<script setup lang="ts">
import PracticeTabs from '@/components/PracticeTabs.vue'
import PartRun from './practice/PartRun.vue'

/**
 * /try "Phản xạ 5 câu": 5 câu Part 5 ngẫu nhiên, chấm ngay từng câu, không cần đăng nhập.
 * Dùng lại màn làm bài Part (giao diện gốc) thay vì một giao diện riêng.
 */
</script>

<template>
  <PracticeTabs />
  <PartRun :part="5" :size="5" />
</template>
