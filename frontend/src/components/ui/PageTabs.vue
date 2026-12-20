<script setup lang="ts">
import type { Component } from 'vue'
import { useRoute } from 'vue-router'

/** Tab gạch chân ở đầu trang (Từ vựng | Bài học | ...). Mỗi tab là một route riêng. */
defineProps<{ tabs: { to: string; label: string; icon?: Component; match?: string[] }[] }>()
const route = useRoute()
const active = (t: { to: string; match?: string[] }) =>
  route.path === t.to || (t.match ?? []).some((m) => route.path === m || route.path.startsWith(m + '/'))
</script>

<template>
  <nav class="-mx-1 mb-7 flex gap-1 overflow-x-auto border-b border-border px-1">
    <RouterLink
      v-for="t in tabs" :key="t.to" :to="t.to"
      class="-mb-px flex shrink-0 items-center gap-2 border-b-[3px] px-4 py-3 text-[1.05rem] transition"
      :class="active(t) ? 'border-brand-600 bg-brand-50/60 font-bold text-brand-700' : 'border-transparent text-fg2 hover:text-fg'"
    >
      <component :is="t.icon" v-if="t.icon" class="size-[18px]" />{{ t.label }}
    </RouterLink>
  </nav>
</template>
