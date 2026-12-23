<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Paginated, QuestionDetail } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'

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
  <div class="">
    <h1 class="text-4xl font-extrabold tracking-tight">Câu hỏi</h1>
    <p class="mt-1 mb-6 text-sm text-fg2">Ngân hàng câu hỏi của hệ thống</p>
    <div class="mb-4 flex flex-wrap gap-3">
      <input v-model="search" class="field max-w-xs" placeholder="Tìm nội dung hoặc mã câu…" @keyup.enter="page = 1; run()" />
      <select v-model="part" class="field max-w-40">
        <option value="">Mọi Part</option>
        <option v-for="p in 7" :key="p" :value="p">Part {{ p }}</option>
      </select>
      <RouterLink to="/admin/cau-hoi/new" class="btn-teal ml-auto">+ Thêm câu hỏi</RouterLink>
    </div>

    <LoadingState :loading="loading && !result" :error="error">
      <div v-if="result" class="panel overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-border bg-app text-fg2"><tr><th class="px-4 py-3">Mã</th><th class="px-4 py-3">Part</th><th class="px-4 py-3">Câu hỏi</th><th class="px-4 py-3">Đáp án</th><th class="px-4 py-3" /></tr></thead>
          <tbody class="divide-y divide-line">
            <tr v-for="q in result.data" :key="q.id">
              <td class="whitespace-nowrap px-4 py-3 text-fg2">{{ q.code ?? q.id }}</td>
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
        <div class="flex items-center justify-between border-t border-border px-4 py-3 text-sm">
          <span class="text-fg2">{{ result.meta.total }} câu</span>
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
