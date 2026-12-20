<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Topic } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'

const topics = ref<Topic[]>([])
const { loading, error, run } = useAsync(async () => {
  topics.value = (await api.get('/topics')).data.data
})
onMounted(run)
</script>

<template>
  <div class="container-page py-10">
    <h1 class="text-3xl font-extrabold">Từ vựng TOEIC theo chủ đề</h1>
    <p class="mt-2 text-muted">Có phiên âm IPA, nghĩa tiếng Việt và câu ví dụ. Đăng nhập để lưu từ đã thuộc.</p>
    <LoadingState :loading="loading" :error="error">
      <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <RouterLink v-for="t in topics" :key="t.id" :to="`/tu-vung/${t.slug}`" class="card p-5 transition hover:border-brand-500">
          <p class="font-bold">{{ t.name }}</p>
          <p class="text-sm text-muted">{{ t.name_en }}</p>
          <div class="mt-4 flex items-center justify-between text-sm">
            <span class="chip">{{ t.words_count }} từ</span>
            <span v-if="t.known_count !== undefined" class="text-muted">Đã thuộc {{ t.known_count }}</span>
          </div>
          <div v-if="t.known_count !== undefined" class="mt-2 h-1.5 rounded-full bg-cream">
            <div class="h-1.5 rounded-full bg-emerald-500" :style="{ width: `${(100 * t.known_count) / (t.words_count || 1)}%` }" />
          </div>
        </RouterLink>
      </div>
    </LoadingState>
  </div>
</template>
