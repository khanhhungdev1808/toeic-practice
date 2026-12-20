<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Test } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'

const tests = ref<Test[]>([])
const { loading, error, run } = useAsync(async () => {
  tests.value = (await api.get('/tests')).data.data
})
onMounted(run)
</script>

<template>
  <div class="container-page py-10">
    <h1 class="text-3xl font-extrabold">Đề thi thử</h1>
    <p class="mt-2 text-muted">Làm bài có tính giờ, nộp bài là có điểm và lời giải chi tiết.</p>

    <LoadingState :loading="loading" :error="error">
      <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <RouterLink v-for="t in tests" :key="t.id" :to="`/de-thi/${t.slug}`" class="card group p-5 transition hover:border-brand-500">
          <div class="mb-3 flex items-center justify-between">
            <span class="chip">{{ t.questions_count }} câu · {{ t.duration_minutes }} phút</span>
            <span v-if="t.best_score" class="text-xs font-semibold text-emerald-700">Tốt nhất: {{ t.best_score }}</span>
          </div>
          <p class="text-lg font-bold group-hover:text-brand-700">{{ t.title }}</p>
          <p class="mt-1 line-clamp-2 text-sm text-muted">{{ t.description }}</p>
          <p v-if="t.attempts_count" class="mt-3 text-xs text-muted">Đã làm {{ t.attempts_count }} lần</p>
        </RouterLink>
      </div>
    </LoadingState>
  </div>
</template>
