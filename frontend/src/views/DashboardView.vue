<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Attempt, Stats } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const stats = ref<Stats | null>(null)
const history = ref<Attempt[]>([])

const { loading, error, run } = useAsync(async () => {
  const [s, h] = await Promise.all([api.get('/me/stats'), api.get('/attempts')])
  stats.value = s.data
  history.value = h.data.data
})
onMounted(run)

const fmt = (d: string) => new Date(d).toLocaleString('vi-VN', { dateStyle: 'short', timeStyle: 'short' })
</script>

<template>
  <div class="container-page py-10">
    <h1 class="text-3xl font-extrabold">Xin chào, {{ auth.user?.name }}</h1>
    <LoadingState :loading="loading" :error="error">
      <template v-if="stats">
        <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4">
          <div class="card p-5"><p class="text-3xl font-extrabold text-brand-600">{{ stats.attempts }}</p><p class="text-sm text-muted">lượt làm đề</p></div>
          <div class="card p-5"><p class="text-3xl font-extrabold text-brand-600">{{ stats.questions_answered }}</p><p class="text-sm text-muted">câu đã làm</p></div>
          <div class="card p-5"><p class="text-3xl font-extrabold text-brand-600">{{ stats.accuracy ?? '—' }}<span v-if="stats.accuracy !== null">%</span></p><p class="text-sm text-muted">tỉ lệ đúng</p></div>
          <div class="card p-5"><p class="text-3xl font-extrabold text-brand-600">{{ stats.words_known }}</p><p class="text-sm text-muted">từ đã thuộc</p></div>
        </div>

        <div v-if="!stats.attempts" class="card mt-6 p-8 text-center">
          <p class="mb-4">Bạn chưa làm đề nào.</p>
          <RouterLink to="/de-thi" class="btn-primary">Làm đề đầu tiên</RouterLink>
        </div>

        <div v-else class="mt-6 grid gap-4 lg:grid-cols-2">
          <!-- Biểu đồ cột đơn giản: tỉ lệ đúng 10 lượt gần nhất -->
          <div class="card p-6">
            <p class="mb-4 font-semibold">Tỉ lệ đúng các lượt gần đây</p>
            <div class="flex h-48 items-end gap-2">
              <RouterLink v-for="r in stats.recent" :key="r.id" :to="`/ket-qua/${r.id}`" class="group flex flex-1 flex-col items-center justify-end gap-1" :title="`${r.test}: ${r.accuracy}%`">
                <span class="text-xs text-muted opacity-0 group-hover:opacity-100">{{ r.accuracy }}%</span>
                <div class="w-full rounded-t-md bg-brand-500 group-hover:bg-brand-700" :style="{ height: `${Math.max(4, r.accuracy)}%` }" />
              </RouterLink>
            </div>
          </div>

          <!-- Dạng câu yếu nhất -->
          <div class="card p-6">
            <p class="mb-4 font-semibold">Theo dạng câu (yếu nhất ở trên)</p>
            <div class="space-y-3">
              <div v-for="c in stats.by_category" :key="c.category">
                <div class="mb-1 flex justify-between text-sm"><span>{{ c.category }}</span><span class="text-muted">{{ c.accuracy }}% ({{ c.correct }}/{{ c.total }})</span></div>
                <div class="h-2 rounded-full bg-cream"><div class="h-2 rounded-full" :class="c.accuracy >= 70 ? 'bg-emerald-500' : c.accuracy >= 40 ? 'bg-accent' : 'bg-rose-400'" :style="{ width: `${c.accuracy}%` }" /></div>
              </div>
            </div>
          </div>
        </div>

        <div v-if="history.length" class="card mt-6 overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-cream text-muted"><tr><th class="px-4 py-3">Đề</th><th class="px-4 py-3">Ngày làm</th><th class="px-4 py-3">Đúng</th><th class="px-4 py-3">Reading</th><th class="px-4 py-3" /></tr></thead>
            <tbody class="divide-y divide-line">
              <tr v-for="a in history" :key="a.id">
                <td class="px-4 py-3 font-medium">{{ a.test?.title }}</td>
                <td class="px-4 py-3 text-muted">{{ fmt(a.submitted_at!) }}</td>
                <td class="px-4 py-3">{{ a.correct_count }}/{{ a.total_questions }}</td>
                <td class="px-4 py-3">{{ a.reading_score ?? '—' }}</td>
                <td class="px-4 py-3 text-right"><RouterLink :to="`/ket-qua/${a.id}`" class="font-semibold text-brand-700">Xem lại</RouterLink></td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
    </LoadingState>
  </div>
</template>
