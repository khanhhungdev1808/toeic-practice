<script setup lang="ts">
import { ArrowRight } from 'lucide-vue-next'

/** Dòng liên kết có ảnh dạng con tem: "Hành trình Việt Nam · Trạm hôm nay..." */
defineProps<{ to: string; img: string; title: string; subtitle?: string; tone?: 'white' | 'mint' }>()
</script>

<template>
  <RouterLink :to="to"
    class="group flex items-center gap-5 rounded-3xl border border-border p-3 pr-6 transition hover:border-brand-500 hover:shadow-[var(--shadow-soft)]"
    :class="tone === 'mint' ? 'bg-gradient-to-r from-brand-50 to-surface' : 'bg-surface'">
    <div class="stamp h-16 w-24 shrink-0 -rotate-2 transition group-hover:rotate-0 sm:h-20 sm:w-32"><img :src="img" alt="" class="size-full rounded-sm object-cover" /></div>
    <div class="min-w-0 flex-1">
      <p class="text-lg font-bold">{{ title }}</p>
      <p v-if="subtitle" class="truncate text-fg2">{{ subtitle }}</p>
    </div>
    <slot />
    <ArrowRight class="size-5 shrink-0 text-brand-700 transition group-hover:translate-x-1" />
  </RouterLink>
</template>
