<script setup lang="ts">
import { GraduationCap, Languages, Lightbulb, NotebookPen, SpellCheck } from 'lucide-vue-next'
import PageTabs from '@/components/ui/PageTabs.vue'

/** Tab chung của khu "Học" */
const tabs = [
  { to: '/hoc', label: 'Từ vựng', icon: Languages, match: ['/hoc/flashcard', '/hoc/ban-tu', '/hoc/quiz', '/hoc/tra-tu', '/tu-vung'] },
  { to: '/hoc/bai-hoc', label: 'Bài học', icon: GraduationCap },
  { to: '/hoc/ngu-phap', label: 'Ngữ pháp', icon: SpellCheck },
  { to: '/hoc/meo-thi', label: 'Mẹo thi', icon: Lightbulb },
  { to: '/hoc/so-tay', label: 'Sổ tay', icon: NotebookPen },
]
</script>

<template>
  <PageTabs :tabs="tabs" />
</template>
