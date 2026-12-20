<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '@/api/client'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const stats = ref({ tests: 0, words: 0, questions: 0, topics: 0 })

onMounted(async () => {
  // đếm nhanh để hiển thị số liệu thật từ API
  const [tests, topics, questions] = await Promise.all([
    api.get('/tests'), api.get('/topics'), api.get('/questions', { params: { per_page: 1 } }),
  ])
  stats.value = {
    tests: tests.data.data.length,
    topics: topics.data.data.length,
    words: topics.data.data.reduce((s: number, t: { words_count: number }) => s + t.words_count, 0),
    questions: questions.data.meta.total,
  }
})

const features = [
  { title: 'Đề thi có đồng hồ', text: 'Làm bài như phòng thi thật, tự nộp khi hết giờ, chấm điểm ngay.', to: '/de-thi' },
  { title: 'Lời giải tiếng Việt', text: 'Mỗi câu có dịch nghĩa, phân tích ngữ pháp và mẹo giải nhanh.', to: '/ngan-hang' },
  { title: 'Flashcard từ vựng', text: 'Học theo 25 chủ đề, đánh dấu từ đã thuộc, lưu tiến độ.', to: '/tu-vung' },
  { title: 'Theo dõi tiến độ', text: 'Biết mình yếu dạng câu nào để ôn đúng chỗ.', to: '/tien-do' },
]
</script>

<template>
  <!-- Hero -->
  <section class="relative overflow-hidden border-b border-line">
    <div class="container-page grid items-center gap-10 py-14 md:grid-cols-2 md:py-20">
      <div>
        <p class="mb-4 text-xs font-bold tracking-widest text-brand-700 uppercase">Luyện thi TOEIC online miễn phí</p>
        <h1 class="text-5xl leading-[1.05] font-extrabold tracking-tight md:text-6xl">
          Học TOEIC.<br />
          <span class="relative text-brand-600">Đi khắp Việt Nam.
            <svg class="absolute -bottom-2 left-1/3 w-2/3" viewBox="0 0 200 8" fill="none"><path d="M2 6c60-6 130-6 196 0" stroke="#f59e0b" stroke-width="3" stroke-linecap="round" /></svg>
          </span>
        </h1>
        <p class="mt-6 max-w-md text-lg text-muted">Lộ trình theo mục tiêu, lời giải tiếng Việt cho từng câu sai và theo dõi tiến độ mỗi ngày.</p>
        <div class="mt-8 flex flex-wrap items-center gap-4">
          <RouterLink to="/try" class="btn-primary text-lg">Thử 5 câu miễn phí →</RouterLink>
          <RouterLink :to="auth.isLoggedIn ? '/de-thi' : '/register'" class="font-semibold text-brand-700 hover:underline">
            {{ auth.isLoggedIn ? 'Vào làm đề' : 'Tạo tài khoản' }} ›
          </RouterLink>
        </div>
        <p class="mt-4 text-sm text-muted">5 phút · Part 5 · Không cần đăng nhập</p>
      </div>
      <div class="relative">
        <img src="/landing/ha-long.svg" alt="Vịnh Hạ Long" class="w-full rounded-3xl" />
        <img src="/landing/junk-boat.svg" alt="" class="absolute bottom-6 left-1/4 w-1/3 animate-[float_6s_ease-in-out_infinite]" />
      </div>
    </div>
  </section>

  <!-- Số liệu -->
  <section class="container-page grid grid-cols-2 gap-6 py-10 md:grid-cols-4">
    <div v-for="s in [
      { n: stats.tests, l: 'đề luyện có chấm điểm' },
      { n: stats.questions, l: 'câu Part 5 kèm lời giải' },
      { n: stats.words.toLocaleString('vi-VN'), l: 'từ vựng có IPA' },
      { n: stats.topics, l: 'chủ đề từ vựng' },
    ]" :key="s.l" class="border-l border-line pl-4">
      <p class="text-4xl font-extrabold text-brand-600">{{ s.n }}</p>
      <p class="text-sm text-muted">{{ s.l }}</p>
    </div>
  </section>

  <!-- Tính năng -->
  <section class="container-page py-6">
    <h2 class="mb-6 text-2xl font-bold">Cách học</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <RouterLink v-for="f in features" :key="f.title" :to="f.to" class="card p-5 transition hover:-translate-y-1 hover:border-brand-500">
        <p class="mb-2 font-bold">{{ f.title }}</p>
        <p class="text-sm text-muted">{{ f.text }}</p>
      </RouterLink>
    </div>
  </section>
</template>

<style>
@keyframes float { 0%, 100% { transform: translateY(0) } 50% { transform: translateY(-8px) } }
</style>
