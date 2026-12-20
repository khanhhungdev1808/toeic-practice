<script setup lang="ts">
import { useRoute } from 'vue-router'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'

/**
 * Đầu trang khu Từ vựng: 4 chế độ học (markup wiCtla_head/wiCtla_tabs chép từ giao diện gốc).
 * Có `title` (trang tổng quan): tiêu đề bên trái, tab bên phải. Không có: tab căn giữa, khung rộng.
 * Slot mặc định là nội dung của chế độ đang chọn.
 */
defineProps<{ title?: string }>()
const route = useRoute()
const items = [
  { to: '/hoc', label: 'Flashcard', icon: I.cards, match: ['/hoc', '/hoc/flashcard'] },
  { to: '/hoc/ban-tu', label: 'Bắn từ vựng', icon: I.sparkles, badge: 'Mới', match: ['/hoc/ban-tu'] },
  { to: '/hoc/quiz', label: 'Quiz', icon: I.help, match: ['/hoc/quiz'] },
  { to: '/hoc/tra-tu', label: 'Tra từ', icon: I.book, match: ['/hoc/tra-tu'] },
]
const active = (m: string[]) => m.includes(route.path) || (m.includes('/hoc/tra-tu') && route.path.startsWith('/tu-vung'))
</script>

<template>
  <div class="wiCtla_container" :class="{ wiCtla_wideContainer: !title }">
    <header class="wiCtla_head" :class="{ wiCtla_headCentered: !title }">
      <div v-if="title" class="wiCtla_headText"><h1 class="wiCtla_title">{{ title }}</h1></div>
      <div class="wiCtla_tabs" role="tablist" aria-label="Chế độ từ vựng">
        <RouterLink v-for="it in items" :key="it.to" :to="it.to" role="tab" :aria-selected="active(it.match)" class="wiCtla_tab" :class="{ wiCtla_tabActive: active(it.match) }">
          <TmIcon :d="it.icon" />
          <span>{{ it.label }}</span>
          <em v-if="it.badge" class="wiCtla_tabBadge">{{ it.badge }}</em>
        </RouterLink>
      </div>
    </header>
    <div class="wiCtla_panelRoot"><slot /></div>
  </div>
</template>
