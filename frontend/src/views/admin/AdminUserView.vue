<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api, errorMessage } from '@/api/client'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import AttemptTable from './AttemptTable.vue'
import StatTile from './StatTile.vue'
import { formatDate, type AdminUser, type AttemptRow } from './types'

interface Detail extends AdminUser {
  progress: { attempts: AttemptRow[]; practice_by_part: { part: number; total: number; correct: number }[]; words_learned: number; writing_count: number }
}

const route = useRoute()
const user = ref<Detail | null>(null)
const tempPassword = ref('')
const actionError = ref('')
const busy = ref(false)

const { loading, error, run } = useAsync(async () => {
  user.value = (await api.get(`/admin/users/${route.params.id}`)).data.data
})
onMounted(run)

async function act(question: string, action: () => Promise<void>) {
  if (!confirm(question)) return
  busy.value = true
  actionError.value = ''
  try {
    await action()
  } catch (e) {
    actionError.value = errorMessage(e)
  } finally {
    busy.value = false
  }
}
function toggleLock() {
  const u = user.value!
  const locked = !u.locked_at
  act(locked ? `Khóa tài khoản ${u.email}? Người này bị đăng xuất ngay.` : `Mở khóa ${u.email}?`, async () => {
    u.locked_at = (await api.put(`/admin/users/${u.id}/lock`, { locked })).data.data.locked_at
  })
}
function resetPassword() {
  const u = user.value!
  act(`Đặt lại mật khẩu của ${u.email}? Mật khẩu cũ sẽ không dùng được nữa.`, async () => {
    tempPassword.value = (await api.post(`/admin/users/${u.id}/reset-password`)).data.password
  })
}
</script>

<template>
  <div>
    <RouterLink to="/admin/nguoi-dung" class="text-sm font-semibold text-brand-700">← Người dùng</RouterLink>
    <LoadingState :loading="loading && !user" :error="error">
      <div v-if="user" class="space-y-6">
        <header class="mt-2 flex flex-wrap items-end justify-between gap-3">
          <div>
            <h1 class="text-4xl font-extrabold tracking-tight">{{ user.name }}</h1>
            <p class="mt-1 text-sm text-fg2">{{ user.email }} · tham gia {{ formatDate(user.created_at) }}<template v-if="user.target_score"> · mục tiêu {{ user.target_score }}</template></p>
            <p v-if="user.locked_at" class="mt-1 text-sm font-semibold text-rose-600">Bị khóa từ {{ formatDate(user.locked_at) }}</p>
          </div>
          <div v-if="user.role !== 'admin'" class="flex gap-2">
            <button class="btn-ghost" :disabled="busy" @click="resetPassword">Đặt lại mật khẩu</button>
            <button class="btn-ghost" :class="{ '!text-rose-600': !user.locked_at }" :disabled="busy" @click="toggleLock">{{ user.locked_at ? 'Mở khóa' : 'Khóa tài khoản' }}</button>
          </div>
        </header>

        <p v-if="actionError" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ actionError }}</p>
        <div v-if="tempPassword" role="status" class="panel p-5 text-sm">
          Mật khẩu tạm: <b class="font-mono text-base select-all">{{ tempPassword }}</b>
          <p class="mt-1 text-fg2">Chỉ hiện lần này. Hãy chép và gửi cho người học.</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
          <StatTile label="Bài thi đã nộp (gần đây)" :value="user.progress.attempts.length" />
          <StatTile label="Từ đã học" :value="user.progress.words_learned" />
          <StatTile label="Bài viết đã nộp" :value="user.progress.writing_count" />
        </div>

        <section>
          <h2 class="mb-2 text-lg font-bold">Luyện tập theo Part</h2>
          <div class="panel p-5 text-sm">
            <p v-if="!user.progress.practice_by_part.length" class="text-fg2">Chưa luyện câu nào.</p>
            <p v-for="p in user.progress.practice_by_part" :key="p.part">Part {{ p.part }}: đúng {{ p.correct }}/{{ p.total }} ({{ Math.round((p.correct / p.total) * 100) }}%)</p>
          </div>
        </section>

        <section>
          <h2 class="mb-2 text-lg font-bold">Bài thi</h2>
          <AttemptTable :rows="user.progress.attempts" />
        </section>
      </div>
    </LoadingState>
  </div>
</template>
