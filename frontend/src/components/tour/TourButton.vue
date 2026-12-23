<script setup lang="ts">
import TmIcon from '@/components/tm/TmIcon.vue'
import { startTour } from '@/composables/useTour'
import type { TOURS } from '@/lib/tours'
import { I } from '@/lib/tmIcons'

defineProps<{ tour: keyof typeof TOURS }>()
</script>

<template>
  <button type="button" @click="startTour(tour)"><TmIcon :d="I.compass" :size="15" />Hướng dẫn</button>
</template>
