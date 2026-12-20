<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Topic } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import { PARTS } from '@/lib/places'
import LearnTabs from './learn/LearnTabs.vue'
import VocabModes from './learn/VocabModes.vue'

const img = (i: number) => PARTS[i % PARTS.length]!.img

const topics = ref<Topic[]>([])
const { loading, error, run } = useAsync(async () => {
  topics.value = (await api.get('/topics')).data.data
})
onMounted(run)
</script>

<template>
  <LearnTabs />
  <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">Chủ đề từ vựng</h1>
      <p class="mt-2 text-lg text-fg2">Có phiên âm IPA, nghĩa tiếng Việt và câu ví dụ.</p>
    </div>
    <VocabModes title="Chủ đề từ vựng" />
  </div>
  <LoadingState :loading="loading" :error="error">
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
      <RouterLink v-for="(t, i) in topics" :key="t.id" :to="`/tu-vung/${t.slug}`" class="group flex items-center gap-4 rounded-3xl border border-border bg-white p-3 pr-5 transition hover:border-brand-500 hover:shadow-[var(--shadow-soft)]">
        <div class="stamp h-20 w-24 shrink-0 -rotate-2 transition group-hover:rotate-0"><img :src="img(i)" alt="" class="size-full rounded-sm object-cover" /></div>
        <div class="min-w-0 flex-1">
          <p class="truncate text-lg font-bold group-hover:text-brand-700">{{ t.name }}</p>
          <p class="truncate text-sm text-fg2">{{ t.name_en }} · {{ t.words_count }} từ</p>
          <div v-if="t.known_count !== undefined" class="mt-2 flex items-center gap-2">
            <div class="h-1.5 flex-1 rounded-full bg-sunken"><div class="h-1.5 rounded-full bg-brand-600" :style="{ width: `${(100 * t.known_count) / (t.words_count || 1)}%` }" /></div>
            <span class="text-xs text-fg2">{{ t.known_count }}/{{ t.words_count }}</span>
          </div>
        </div>
      </RouterLink>
    </div>
  </LoadingState>
</template>
