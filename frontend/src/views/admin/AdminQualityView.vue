<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api, errorMessage } from '@/api/client'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import { formatDate } from './types'

interface Summary { id: number; code: string | null; part: number; stem: string; answer: string }
interface Quality {
  reports: { id: number; reason: string; note: string | null; created_at: string; user: string; question: Summary }[]
  suspicious: { question: Summary; total: number; wrong: number; top_choice: string }[]
}
const REASONS: Record<string, string> = { answer: 'Sai đáp án', media: 'Lỗi audio/ảnh', text: 'Sai chữ, sai lời giải', other: 'Lỗi khác' }

const data = ref<Quality | null>(null)
const actionError = ref('')
const { loading, error, run } = useAsync(async () => {
  data.value = (await api.get('/admin/quality')).data.data
})
onMounted(run)

async function resolve(id: number) {
  actionError.value = ''
  try {
    await api.put(`/admin/reports/${id}/resolve`)
    data.value!.reports = data.value!.reports.filter((r) => r.id !== id)
  } catch (e) {
    actionError.value = errorMessage(e)
  }
}
</script>

<template>
  <div>
    <h1 class="text-4xl font-extrabold tracking-tight">Chất lượng</h1>
    <p class="mt-1 mb-6 text-sm text-fg2">Câu người học báo lỗi và câu nhiều người làm sai</p>
    <LoadingState :loading="loading && !data" :error="error">
      <div v-if="data" class="space-y-6">
        <section>
          <h2 class="mb-2 text-lg font-bold">Báo lỗi đang chờ ({{ data.reports.length }})</h2>
          <p v-if="actionError" class="mb-2 text-sm text-rose-600">{{ actionError }}</p>
          <div class="panel divide-y divide-line">
            <p v-if="!data.reports.length" class="p-5 text-sm text-fg2">Không có báo lỗi nào.</p>
            <div v-for="r in data.reports" :key="r.id" class="flex flex-wrap items-start gap-3 px-5 py-3 text-sm">
              <div class="min-w-0 flex-1">
                <p><b class="text-rose-600">{{ REASONS[r.reason] ?? r.reason }}</b><template v-if="r.note"> · {{ r.note }}</template></p>
                <p class="truncate">{{ r.question.stem || r.question.code }}</p>
                <p class="text-xs text-fg2">Part {{ r.question.part }} · {{ r.question.code ?? r.question.id }} · {{ r.user }} · {{ formatDate(r.created_at) }}</p>
              </div>
              <RouterLink :to="`/admin/cau-hoi/${r.question.id}`" class="font-semibold text-brand-700">Sửa câu</RouterLink>
              <button type="button" class="text-fg2" @click="resolve(r.id)">Đã xử lý</button>
            </div>
          </div>
        </section>

        <section>
          <h2 class="mb-1 text-lg font-bold">Câu đáng ngờ</h2>
          <p class="mb-2 text-sm text-fg2">Từ 5 lượt làm trở lên và ít nhất 70% làm sai. Phương án được chọn nhiều nhất khác đáp án thì nên kiểm tra lại đáp án.</p>
          <div class="panel divide-y divide-line">
            <p v-if="!data.suspicious.length" class="p-5 text-sm text-fg2">Chưa có câu nào. Danh sách này cần nhiều người làm bài mới có số liệu.</p>
            <div v-for="s in data.suspicious" :key="s.question.id" class="flex flex-wrap items-start gap-3 px-5 py-3 text-sm">
              <div class="min-w-0 flex-1">
                <p class="truncate">{{ s.question.stem || s.question.code }}</p>
                <p class="text-xs text-fg2">
                  Part {{ s.question.part }} · sai {{ s.wrong }}/{{ s.total }} · đáp án {{ s.question.answer }}
                  <b v-if="s.top_choice !== s.question.answer" class="text-rose-600">· đa số chọn {{ s.top_choice }}</b>
                </p>
              </div>
              <RouterLink :to="`/admin/cau-hoi/${s.question.id}`" class="font-semibold text-brand-700">Sửa câu</RouterLink>
            </div>
          </div>
        </section>
      </div>
    </LoadingState>
  </div>
</template>
