<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Paginated, QuestionDetail } from '@/api/types'
import ChoiceList from '@/components/ChoiceList.vue'
import ExplanationBox from '@/components/ExplanationBox.vue'
import LoadingState from '@/components/LoadingState.vue'
import StemText from '@/components/StemText.vue'
import { useAsync } from '@/composables/useAsync'
import PracticeTabs from '@/components/PracticeTabs.vue'
import { catLabel } from '@/lib/categories'

const categories = ref<{ category: string; total: number }[]>([])
const category = ref('')
const search = ref('')
const page = ref(1)
const result = ref<Paginated<QuestionDetail> | null>(null)
const picked = ref<Record<number, string>>({}) // câu nào đã chọn đáp án thì hiện lời giải

const { loading, error, run } = useAsync(async () => {
  const { data } = await api.get('/questions', {
    params: { part: 5, category: category.value || undefined, search: search.value || undefined, page: page.value, per_page: 10 },
  })
  result.value = data
})

onMounted(async () => {
  // chỉ lấy dạng câu của Part 5
  categories.value = (await api.get('/questions/categories')).data.data.filter((c: { part: number }) => c.part === 5)
  run()
})
watch([category], () => { page.value = 1; run() })
watch(page, run)

let debounce: number | undefined
watch(search, () => {
  window.clearTimeout(debounce)
  debounce = window.setTimeout(() => { page.value = 1; run() }, 400) // chờ người dùng gõ xong
})
</script>

<template>
  <PracticeTabs />
  <div class="">
    <h1 class="text-4xl font-extrabold tracking-tight">Ngân hàng câu Part 5</h1>
    <p class="mt-2 text-fg2">Chọn đáp án để xem lời giải tiếng Việt ngay.</p>

    <div class="mt-6 flex flex-wrap gap-2">
      <button class="rounded-full border px-4 py-2" :class="!category ? 'border-brand-600 bg-brand-600 text-white' : 'border-border bg-white'" @click="category = ''">Tất cả</button>
      <button v-for="c in categories" :key="c.category" class="rounded-full border px-4 py-2"
        :class="category === c.category ? 'border-brand-600 bg-brand-600 text-white' : 'border-border bg-white'"
        @click="category = c.category">{{ catLabel(c.category) }} <span class="opacity-60">{{ c.total }}</span></button>
    </div>
    <input v-model="search" class="field mt-4 max-w-md" placeholder="Tìm theo nội dung câu hỏi…" />

    <LoadingState :loading="loading && !result" :error="error">
      <div v-if="result" class="mt-6 space-y-4" :class="{ 'opacity-60': loading }">
        <div v-for="q in result.data" :key="q.id" class="panel space-y-4 p-6">
          <div class="flex gap-2"><span class="tag-teal">{{ catLabel(q.category) }}</span><span v-if="q.level" class="tag-teal">{{ q.level }}+</span><span class="ml-auto text-xs text-fg2">{{ q.code }}</span></div>
          <StemText :text="q.stem" />
          <ChoiceList :choices="q.choices" :selected="picked[q.id]" :answer="picked[q.id] ? q.answer : null" @select="(l) => (picked[q.id] = l)" />
          <ExplanationBox v-if="picked[q.id]" :question="q" />
        </div>

        <p v-if="!result.data.length" class="py-8 text-center text-fg2">Không tìm thấy câu nào.</p>

        <div v-if="result.meta.last_page > 1" class="flex items-center justify-center gap-3 pt-4">
          <button class="btn-ghost" :disabled="page === 1" @click="page--">← Trước</button>
          <span class="text-sm text-fg2">Trang {{ result.meta.current_page }}/{{ result.meta.last_page }}</span>
          <button class="btn-ghost" :disabled="page === result.meta.last_page" @click="page++">Sau →</button>
        </div>
      </div>
    </LoadingState>
  </div>
</template>
