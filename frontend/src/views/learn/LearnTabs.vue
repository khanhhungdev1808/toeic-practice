<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import QuickSearch from '@/components/shell/QuickSearch.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'

/** Thanh tab chung của khu "Học" (markup sm0v6q_* chép từ giao diện gốc) */
const route = useRoute()
const tabs = [
  { to: '/hoc', label: 'Từ vựng', icon: I.vocab, match: ['/hoc', '/hoc/flashcard', '/hoc/ban-tu', '/hoc/quiz', '/hoc/tra-tu', '/tu-vung'] },
  { to: '/hoc/bai-hoc', label: 'Bài học', icon: I.lesson, match: ['/hoc/bai-hoc'] },
  { to: '/hoc/ngu-phap', label: 'Ngữ pháp', icon: I.grammar, match: ['/hoc/ngu-phap'] },
  { to: '/hoc/meo-thi', label: 'Mẹo thi', icon: I.tip, match: ['/hoc/meo-thi'] },
  { to: '/hoc/so-tay', label: 'Sổ tay', icon: I.notebook, match: ['/hoc/so-tay'] },
]
const current = computed(() => tabs.find((t) => t.match.some((m) => route.path === m || (m !== '/hoc' && route.path.startsWith(m + '/'))))?.to)
const searchOpen = ref(false)
</script>

<template>
  <div class="sm0v6q_row" data-area="review">
    <nav class="sm0v6q_strip" aria-label="Học">
      <RouterLink v-for="t in tabs" :key="t.to" :to="t.to" class="sm0v6q_tab" :class="{ sm0v6q_current: current === t.to }">
        <TmIcon :d="t.icon" />{{ t.label }}
      </RouterLink>
    </nav>
    <button type="button" class="y11HfG_button" aria-label="Tìm nhanh trang hoặc chuyên đề" @click="searchOpen = true">
      <TmIcon :d="I.search" :size="18" />
    </button>
  </div>
  <QuickSearch v-model:open="searchOpen" />
</template>
