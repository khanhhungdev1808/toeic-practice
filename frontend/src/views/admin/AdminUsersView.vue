<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Paginated } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import { formatDate, type AdminUser } from './types'

const result = ref<Paginated<AdminUser> | null>(null)
const search = ref('')
const page = ref(1)
const { loading, error, run } = useAsync(async () => {
  result.value = (await api.get('/admin/users', { params: { search: search.value || undefined, page: page.value } })).data
})
onMounted(run)
watch(page, run)
const find = () => (page.value === 1 ? run() : (page.value = 1))
</script>

<template>
  <div>
    <h1 class="text-4xl font-extrabold tracking-tight">Người dùng</h1>
    <p class="mt-1 mb-6 text-sm text-fg2">Xem tiến độ, khóa tài khoản, đặt lại mật khẩu</p>
    <input v-model="search" class="field mb-4 max-w-xs" placeholder="Tìm tên hoặc email…" @keyup.enter="find" />
    <LoadingState :loading="loading && !result" :error="error">
      <div v-if="result" class="panel overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-border bg-app text-fg2"><tr><th class="px-4 py-3">Tên</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Bài thi</th><th class="px-4 py-3">Tham gia</th><th class="px-4 py-3">Trạng thái</th></tr></thead>
          <tbody class="divide-y divide-line">
            <tr v-for="u in result.data" :key="u.id">
              <td class="px-4 py-3"><RouterLink :to="`/admin/nguoi-dung/${u.id}`" class="font-semibold text-brand-700">{{ u.name }}</RouterLink></td>
              <td class="px-4 py-3">{{ u.email }}</td>
              <td class="px-4 py-3">{{ u.attempts_count }}</td>
              <td class="px-4 py-3 text-fg2">{{ formatDate(u.created_at) }}</td>
              <td class="px-4 py-3">
                <span v-if="u.role === 'admin'" class="tag-teal">Quản trị</span>
                <span v-else-if="u.locked_at" class="font-semibold text-rose-600">Bị khóa</span>
                <span v-else class="text-fg2">Hoạt động</span>
              </td>
            </tr>
          </tbody>
        </table>
        <p v-if="!result.data.length" class="p-5 text-sm text-fg2">Không tìm thấy người dùng nào.</p>
        <div class="flex items-center justify-between border-t border-border px-4 py-3 text-sm">
          <span class="text-fg2">{{ result.meta.total }} tài khoản</span>
          <div class="flex gap-2">
            <button class="btn-ghost !py-1" :disabled="page === 1" @click="page--">←</button>
            <span class="px-2 py-1">{{ page }}/{{ result.meta.last_page }}</span>
            <button class="btn-ghost !py-1" :disabled="page === result.meta.last_page" @click="page++">→</button>
          </div>
        </div>
      </div>
    </LoadingState>
  </div>
</template>
