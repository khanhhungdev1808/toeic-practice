<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import QuickSearch from '@/components/shell/QuickSearch.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'

/** Thanh tab khu "Luyện tập" (markup sm0v6q_* giống khu Học, data-area đổi màu theo khu) */
const route = useRoute()
const tabs = [
  { to: '/luyen-tap', label: 'Gợi ý', icon: I.target, on: (p: string) => p === '/luyen-tap' },
  { to: '/luyen-tap/part/1', label: 'Nghe', icon: I.headphones, on: (p: string) => /^\/luyen-tap\/part\/[1-4]$/.test(p) },
  { to: '/luyen-tap/part/5', label: 'Đọc', icon: I.bookOpen, on: (p: string) => /^\/luyen-tap\/part\/[5-7]$/.test(p) || p === '/ngan-hang' },
  { to: '/luyen-tap/viet', label: 'Viết', icon: I.pencil, on: (p: string) => p === '/luyen-tap/viet' },
  { to: '/try', label: 'Phản xạ 5 câu', icon: I.zap, on: (p: string) => p === '/try' },
]
const current = computed(() => tabs.find((t) => t.on(route.path))?.to)
const searchOpen = ref(false)
</script>

<template>
  <div class="sm0v6q_row" data-area="practice">
    <nav class="sm0v6q_strip" aria-label="Luyện tập">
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
