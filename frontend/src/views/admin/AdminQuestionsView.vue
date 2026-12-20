<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Paginated, QuestionDetail } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import AdminNav from './AdminNav.vue'

const result = ref<Paginated<QuestionDetail> | null>(null)
const search = ref('')
const part = ref('')
const page = ref(1)

const { loading, error, run } = useAsync(async () => {
  result.value = (await api.get('/admin/questions', {
    params: { search: search.value || undefined, part: part.value || undefined, page: page.value },
  })).data
})
onMounted(run)
watch([part, page], run)

async function remove(q: QuestionDetail) {
  if (!confirm(`Xóa câu ${q.code ?? q.id}?`)) return
  await api.delete(`/admin/questions/${q.id}`)
  run()
}
</script>

<template>
  <div class="container-page py-10">
    <h1 class="mb-4 text-3xl font-extrabold">Quản trị</h1>
    <AdminNav />
    <div class="mb-4 flex flex-wrap gap-3">
      <input v-model="search" class="input max-w-xs" placeholder="Tìm nội dung hoặc mã câu…" @keyup.enter="page = 1; run()" />
      <select v-model="part" class="input max-w-40">
        <option value="">Mọi Part</option>
        <option v-for="p in 7" :key="p" :value="p">Part {{ p }}</option>
      </select>
      <RouterLink to="/admin/cau-hoi/new" class="btn-primary ml-auto">+ Thêm câu hỏi</RouterLink>
    </div>

    <LoadingState :loading="loading && !result" :error="error">
      <div v-if="result" class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-line bg-cream text-muted"><tr><th class="px-4 py-3">Mã</th><th class="px-4 py-3">Part</th><th class="px-4 py-3">Câu hỏi</th><th class="px-4 py-3">Đáp án</th><th class="px-4 py-3" /></tr></thead>
          <tbody class="divide-y divide-line">
            <tr v-for="q in result.data" :key="q.id">
              <td class="px-4 py-3 text-muted">{{ q.code ?? q.id }}</td>
              <td class="px-4 py-3">{{ q.part }}</td>
              <td class="max-w-md truncate px-4 py-3">{{ q.stem }}</td>
              <td class="px-4 py-3 font-semibold">{{ q.answer }}</td>
              <td class="space-x-3 px-4 py-3 text-right whitespace-nowrap">
                <RouterLink :to="`/admin/cau-hoi/${q.id}`" class="font-semibold text-brand-700">Sửa</RouterLink>
                <button class="text-rose-600" @click="remove(q)">Xóa</button>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="flex items-center justify-between border-t border-line px-4 py-3 text-sm">
          <span class="text-muted">{{ result.meta.total }} câu</span>
          <div class="flex gap-2">
            <button class="btn-outline !py-1" :disabled="page === 1" @click="page--">←</button>
            <span class="px-2 py-1">{{ page }}/{{ result.meta.last_page }}</span>
            <button class="btn-outline !py-1" :disabled="page === result.meta.last_page" @click="page++">→</button>
          </div>
        </div>
      </div>
    </LoadingState>
  </div>
</template>
