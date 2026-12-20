<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppFooter from '@/components/AppFooter.vue'
import AppHeader from '@/components/AppHeader.vue'
import AppShell from '@/components/shell/AppShell.vue'

const route = useRoute()
// Chọn khung theo meta.layout của route (xem router/index.ts)
const layout = computed(() => route.meta.layout ?? 'app')
</script>

<template>
  <div v-if="layout === 'landing'" class="flex min-h-screen flex-col">
    <AppHeader />
    <main class="flex-1"><RouterView /></main>
    <AppFooter />
  </div>
  <RouterView v-else-if="layout === 'bare'" />
  <AppShell v-else><RouterView /></AppShell>
</template>
