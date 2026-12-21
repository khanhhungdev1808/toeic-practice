<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import PracticeTabs from '@/components/PracticeTabs.vue'
import WritingList from '@/components/writing/WritingList.vue'
import WritingSession from '@/components/writing/WritingSession.vue'

/** /luyen-tap/viet: không có ?task thì hiện danh sách, có thì mở đề (đổi đề = đổi query, nút Back của trình duyệt vẫn đúng) */
const route = useRoute()
const router = useRouter()
const slug = computed(() => (typeof route.query.task === 'string' ? route.query.task : null))
const open = (task: string) => router.push({ query: { task } })
</script>

<template>
  <PracticeTabs />
  <WritingSession v-if="slug" :key="slug" :slug="slug" @back="router.push({ query: {} })" />
  <WritingList v-else @open="open" />
</template>
