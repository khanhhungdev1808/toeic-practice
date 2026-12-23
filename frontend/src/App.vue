<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppShell from '@/components/shell/AppShell.vue'
import PageTour from '@/components/tour/PageTour.vue'
import WordLookup from '@/components/WordLookup.vue'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()
// Chọn khung theo meta.layout của route (xem router/index.ts)
const layout = computed(() => route.meta.layout ?? 'app')
</script>

<template>
  <!-- 'bare': trang tự dựng toàn bộ khung (trang chủ, đăng nhập, phòng thi) -->
  <RouterView v-if="layout === 'bare'" />
  <AppShell v-else><RouterView /></AppShell>
  <!-- Phòng thi thật không cho tra từ: tra được thì điểm thi không còn đúng sức -->
  <PageTour />
  <WordLookup v-if="route.name !== 'exam' && !auth.isAdmin" />
</template>
