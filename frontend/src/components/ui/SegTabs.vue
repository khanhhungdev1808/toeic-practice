<script setup lang="ts">
import type { Component } from 'vue'
import { useRoute } from 'vue-router'

/** Nhóm nút dạng viên thuốc (Flashcard | Bắn từ | Quiz | Tra từ). Dùng route hoặc v-model. */
const props = defineProps<{ items: { to?: string; value?: string; label: string; icon?: Component; badge?: string }[] }>()
const model = defineModel<string>()
const route = useRoute()
const isOn = (i: (typeof props.items)[number]) => (i.to ? route.path === i.to : model.value === i.value)
</script>

<template>
  <div class="inline-flex max-w-full gap-1 overflow-x-auto rounded-3xl border border-border bg-surface p-1.5">
    <component
      :is="i.to ? 'RouterLink' : 'button'" v-for="i in items" :key="i.label" :to="i.to"
      class="flex shrink-0 items-center gap-2 rounded-2xl px-5 py-2.5 font-semibold transition"
      :class="isOn(i) ? 'bg-brand-50 text-brand-700' : 'text-fg2 hover:text-fg'"
      @click="i.value && (model = i.value)"
    >
      <component :is="i.icon" v-if="i.icon" class="size-[18px]" />{{ i.label }}
      <span v-if="i.badge" class="rounded-full bg-brand-100 px-2 py-0.5 text-xs font-bold text-brand-700">{{ i.badge }}</span>
    </component>
  </div>
</template>
