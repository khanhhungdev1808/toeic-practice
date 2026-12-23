<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '@/api/client'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import AttemptTable from './AttemptTable.vue'
import StatTile from './StatTile.vue'
import type { AttemptRow } from './types'

interface Overview {
  users: { total: number; new_this_week: number; active_this_week: number; locked: number }
  activity: { attempts_this_week: number; practice_this_week: number }
  content: {
    questions_by_part: Record<string, number>; tests_published: number; tests_hidden: number
    open_reports: number; flawed_count: number; flawed: { id: number; code: string | null; part: number; issues: string[] }[]
  }
  recent_attempts: AttemptRow[]
}

const data = ref<Overview | null>(null)
const { loading, error, run } = useAsync(async () => {
  data.value = (await api.get('/admin/overview')).data.data
})
onMounted(run)
const sum = (counts: Record<string, number>) => Object.values(counts).reduce((a, b) => a + b, 0)
</script>

<template>
  <div>
    <h1 class="text-4xl font-extrabold tracking-tight">Tổng quan</h1>
    <p class="mt-1 mb-6 text-sm text-fg2">Người học, hoạt động 7 ngày gần nhất và tình trạng nội dung</p>
    <LoadingState :loading="loading && !data" :error="error">
      <div v-if="data" class="space-y-6">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <StatTile label="Người học" :value="data.users.total" :note="`${data.users.new_this_week} mới trong tuần · ${data.users.locked} bị khóa`" />
          <StatTile label="Có học trong 7 ngày" :value="data.users.active_this_week" />
          <StatTile label="Bài thi đã nộp (7 ngày)" :value="data.activity.attempts_this_week" />
          <StatTile label="Câu luyện tập (7 ngày)" :value="data.activity.practice_this_week" />
        </div>

        <section>
          <h2 class="mb-2 text-lg font-bold">Nội dung</h2>
          <div class="panel space-y-3 p-5 text-sm">
            <p><b>{{ sum(data.content.questions_by_part) }}</b> câu hỏi · <b>{{ data.content.tests_published }}</b> đề công khai · {{ data.content.tests_hidden }} đề ẩn</p>
            <p class="text-fg2"><span v-for="(n, p) in data.content.questions_by_part" :key="p" class="mr-4 inline-block">Part {{ p }}: {{ n }}</span></p>
            <p v-if="data.content.open_reports"><RouterLink to="/admin/chat-luong" class="font-semibold text-rose-600">{{ data.content.open_reports }} báo lỗi đang chờ xử lý →</RouterLink></p>
            <p v-if="!data.content.flawed_count" class="text-emerald-700">Không có câu nào thiếu audio, ảnh, đoạn văn hay lời giải.</p>
            <template v-else>
              <p class="font-semibold text-rose-600">{{ data.content.flawed_count }} câu còn thiếu dữ liệu</p>
              <p v-for="q in data.content.flawed" :key="q.id">
                <RouterLink :to="`/admin/cau-hoi/${q.id}`" class="font-semibold text-brand-700">{{ q.code ?? q.id }}</RouterLink>
                · Part {{ q.part }} · {{ q.issues.join(', ') }}
              </p>
            </template>
          </div>
        </section>

        <section>
          <h2 class="mb-2 text-lg font-bold">Bài thi mới nộp</h2>
          <AttemptTable :rows="data.recent_attempts" />
        </section>
      </div>
    </LoadingState>
  </div>
</template>
