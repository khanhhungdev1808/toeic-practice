<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppFooter from '@/components/AppFooter.vue'
import AppHeader from '@/components/AppHeader.vue'

const route = useRoute()
// Phòng thi dùng toàn màn hình, không hiện header/footer
const focusMode = computed(() => route.name === 'exam')
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <AppHeader v-if="!focusMode" />
    <main class="flex-1">
      <RouterView />
    </main>
    <AppFooter v-if="!focusMode" />
  </div>
</template>
