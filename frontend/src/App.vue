<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/shell/AppShell.vue'

const route = useRoute()
// Chọn khung theo meta.layout của route (xem router/index.ts)
const layout = computed(() => route.meta.layout ?? 'app')
</script>

<template>
  <!-- 'bare': trang tự dựng toàn bộ khung (trang chủ, đăng nhập, phòng thi) -->
  <RouterView v-if="layout === 'bare'" />
  <AppShell v-else><RouterView /></AppShell>
</template>
