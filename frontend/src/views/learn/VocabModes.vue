<script setup lang="ts">
import { BookMarked, CircleHelp, Columns2, Crosshair } from 'lucide-vue-next'
import SegTabs from '@/components/ui/SegTabs.vue'

/** Các cách học từ vựng */
const items = [
  { to: '/hoc/flashcard', label: 'Flashcard', icon: Columns2 },
  { to: '/hoc/ban-tu', label: 'Bắn từ vựng', icon: Crosshair, badge: 'Mới' },
  { to: '/hoc/quiz', label: 'Quiz', icon: CircleHelp },
  { to: '/hoc/tra-tu', label: 'Tra từ', icon: BookMarked },
]
</script>

<template>
  <SegTabs :items="items" />
</template>
