<script setup lang="ts">
import { BookOpen, Target, Zap } from 'lucide-vue-next'
import PageTabs from '@/components/ui/PageTabs.vue'

const tabs = [
  { to: '/luyen-tap', label: 'Gợi ý', icon: Target, match: ['/luyen-tap/part'] },
  { to: '/ngan-hang', label: 'Ngân hàng Part 5', icon: BookOpen },
  { to: '/try', label: 'Phản xạ 5 câu', icon: Zap },
]
</script>

<template>
  <PageTabs :tabs="tabs" />
</template>
