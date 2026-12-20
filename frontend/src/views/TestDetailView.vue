<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api/client'
import type { Test } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()
const test = ref<Test | null>(null)

const { loading, error, run } = useAsync(async () => {
  test.value = (await api.get(`/tests/${route.params.slug}`)).data.data
  document.title = `${test.value!.title} | TOEIC Practice`
})
onMounted(run)

const partNames: Record<string, string> = {
  1: 'Mô tả tranh', 2: 'Hỏi – Đáp', 3: 'Hội thoại ngắn', 4: 'Bài nói ngắn',
  5: 'Hoàn thành câu', 6: 'Hoàn thành đoạn văn', 7: 'Đọc hiểu',
}
</script>

<template>
  <div class="container-page max-w-3xl py-10">
    <LoadingState :loading="loading" :error="error">
      <template v-if="test">
        <RouterLink to="/de-thi" class="text-sm text-muted hover:text-ink">← Tất cả đề</RouterLink>
        <h1 class="mt-3 text-3xl font-extrabold">{{ test.title }}</h1>
        <p class="mt-2 text-muted">{{ test.description }}</p>

        <div class="my-8 grid grid-cols-2 gap-4">
          <div class="card p-5"><p class="text-3xl font-extrabold text-brand-600">{{ test.questions_count }}</p><p class="text-sm text-muted">câu hỏi</p></div>
          <div class="card p-5"><p class="text-3xl font-extrabold text-brand-600">{{ test.duration_minutes }}</p><p class="text-sm text-muted">phút</p></div>
        </div>

        <div class="card mb-8 divide-y divide-line">
          <div v-for="(count, part) in test.parts" :key="part" class="flex justify-between px-5 py-3">
            <span><b>Part {{ part }}</b> · {{ partNames[part] }}</span><span class="text-muted">{{ count }} câu</span>
          </div>
        </div>

        <ul class="mb-8 list-disc space-y-1 pl-5 text-sm text-muted">
          <li>Đồng hồ bắt đầu chạy khi bạn vào phòng thi, hết giờ bài sẽ tự nộp.</li>
          <li>Đáp án được lưu tạm trên trình duyệt, lỡ tải lại trang vẫn làm tiếp được.</li>
          <li>Điểm quy đổi chỉ là <b>ước tính</b> theo tỉ lệ câu đúng.</li>
        </ul>

        <RouterLink v-if="auth.isLoggedIn" :to="`/thi/${test.slug}`" class="btn-primary w-full text-lg">Bắt đầu làm bài</RouterLink>
        <RouterLink v-else :to="{ name: 'login', query: { redirect: `/thi/${test.slug}` } }" class="btn-primary w-full text-lg">Đăng nhập để làm bài</RouterLink>
      </template>
    </LoadingState>
  </div>
</template>
