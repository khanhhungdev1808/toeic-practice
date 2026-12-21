<script setup lang="ts">
import { CircleCheck } from 'lucide-vue-next'
import type { Component } from 'vue'

defineProps<{ title: string; text?: string; icon?: Component }>()
</script>

<template>
  <div class="rounded-[2rem] border-2 border-dashed border-border bg-surface px-6 py-14 text-center">
    <div class="mx-auto mb-5 grid size-20 place-items-center rounded-full bg-brand-50 text-brand-600">
      <component :is="icon ?? CircleCheck" class="size-10" />
    </div>
    <p class="text-2xl font-extrabold">{{ title }}</p>
    <p v-if="text" class="mx-auto mt-2 max-w-lg text-fg2">{{ text }}</p>
    <div class="mt-6 flex flex-wrap justify-center gap-3"><slot /></div>
  </div>
</template>
