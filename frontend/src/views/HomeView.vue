<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { ArrowRight, ChevronRight, Clock, Compass } from 'lucide-vue-next'
import HaLongScene from '@/components/HaLongScene.vue'
import { api } from '@/api/client'
import HeroQuiz from '@/components/HeroQuiz.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const stats = ref({ tests: 0, words: 0, questions: 0, topics: 0 })

onMounted(async () => {
  // đếm nhanh để hiển thị số liệu thật từ API
  try {
    const [tests, topics, questions] = await Promise.all([
      api.get('/tests'), api.get('/topics'), api.get('/questions', { params: { per_page: 1 } }),
    ])
    stats.value = {
      tests: tests.data.data.length,
      topics: topics.data.data.length,
      words: topics.data.data.reduce((s: number, t: { words_count: number }) => s + t.words_count, 0),
      questions: questions.data.meta.total,
    }
  } catch {
    /* API chưa chạy: giữ số 0 */
  }
})

const features = [
  { title: 'Đề thi có đồng hồ', text: 'Làm bài như phòng thi thật, tự nộp khi hết giờ, chấm điểm ngay.', to: '/de-thi', img: '/landing/journey/khue-van.svg', place: 'Hà Nội' },
  { title: 'Lời giải tiếng Việt', text: 'Mỗi câu có dịch nghĩa, phân tích, bẫy và mẹo giải nhanh.', to: '/ngan-hang', img: '/landing/journey/hoi-an.svg', place: 'Hội An' },
  { title: 'Flashcard từ vựng', text: 'Học theo 25 chủ đề, đánh dấu từ đã thuộc, lưu tiến độ.', to: '/tu-vung', img: '/landing/journey/da-lat.svg', place: 'Đà Lạt' },
  { title: 'Theo dõi tiến độ', text: 'Biết mình yếu dạng câu nào để ôn đúng chỗ.', to: '/tien-do', img: '/landing/journey/sa-pa.svg', place: 'Sa Pa' },
]
</script>

<template>
  <!-- Hero: chữ bên trái, cảnh Hạ Long động tràn ra mép phải (bố cục giống toeicmaster) -->
  <div class="overflow-x-clip border-b border-line bg-cream">
    <section class="relative isolate mx-auto grid max-w-[1232px] px-6 lg:min-h-[clamp(540px,43vw,660px)] lg:grid-cols-[minmax(0,49%)_minmax(0,1fr)]">
      <div class="relative z-[1] self-center pt-9 text-center lg:py-16 lg:text-left">
        <p class="mb-4 flex items-center justify-center gap-2 text-[0.72rem] font-extrabold tracking-[0.1em] text-brand-700 uppercase lg:justify-start">
          <Compass class="size-4" /> Luyện thi TOEIC online miễn phí
        </p>
        <h1 class="text-[2.6rem] leading-[1.08] font-extrabold tracking-[-0.045em] text-ink sm:text-6xl lg:text-[4.1rem]">
          Học TOEIC.<br />
          <span class="relative inline-block text-brand-600">Đi khắp Việt Nam.
            <svg class="absolute -bottom-2 left-[34%] w-[66%]" viewBox="0 0 200 10" fill="none" preserveAspectRatio="none"><path d="M2 7c60-6 130-6 196 0" stroke="#f5b041" stroke-width="4" stroke-linecap="round" /></svg>
          </span>
        </h1>
        <p class="mx-auto mt-6 max-w-[42ch] text-[1.05rem] leading-[1.75] text-muted text-balance lg:mx-0 lg:max-w-[28rem]">
          Lộ trình riêng theo mục tiêu, lời giải tiếng Việt cho từng câu sai và bộ tem bưu thiếp để bạn sưu tầm qua từng Part.
        </p>
        <div class="mt-7 flex flex-wrap items-center justify-center gap-x-6 gap-y-3 lg:justify-start">
          <RouterLink to="/try" class="inline-flex items-center gap-2.5 rounded-2xl bg-brand-600 px-6 py-4 font-bold text-white shadow-[0_5px_0_#0b4f49] transition hover:-translate-y-0.5 hover:bg-brand-700">
            Thử 5 câu miễn phí <ArrowRight class="size-5" />
          </RouterLink>
          <a href="#cau-mau" class="inline-flex items-center gap-1 font-bold text-ink hover:text-brand-700">Xem câu mẫu <ChevronRight class="size-4" /></a>
        </div>
        <p class="mt-5 flex items-center justify-center gap-2 text-[0.83rem] font-semibold text-muted lg:justify-start">
          <Clock class="size-4" /> 5 phút · Part 5 · Không cần đăng nhập
        </p>
      </div>
      <HaLongScene />
    </section>
  </div>

  <!-- Câu mẫu: làm thử 1 câu ngay trên trang chủ -->
  <section id="cau-mau" class="container-page scroll-mt-20 pt-14">
    <div class="mx-auto max-w-3xl">
      <p class="mb-2 text-xs font-bold tracking-widest text-accent-dark uppercase">Câu mẫu</p>
      <h2 class="mb-6 text-3xl font-extrabold">Thử một câu Part 5</h2>
      <HeroQuiz />
      <div class="mt-6 flex flex-wrap items-center gap-5 text-sm font-semibold">
        <RouterLink :to="auth.isLoggedIn ? '/de-thi' : '/register'" class="text-brand-700 hover:underline">
          {{ auth.isLoggedIn ? 'Vào làm đề thi thử' : 'Tạo tài khoản miễn phí' }} ›
        </RouterLink>
        <RouterLink to="/tu-vung" class="text-muted hover:text-ink">Học từ vựng ›</RouterLink>
      </div>
    </div>
  </section>

  <!-- Số liệu -->
  <section class="container-page grid grid-cols-2 gap-6 py-12 md:grid-cols-4">
    <div v-for="s in [
      { n: stats.tests, l: 'đề luyện có chấm điểm' },
      { n: stats.questions.toLocaleString('vi-VN'), l: 'câu Part 5 kèm lời giải' },
      { n: stats.words.toLocaleString('vi-VN'), l: 'từ vựng có IPA' },
      { n: stats.topics, l: 'chủ đề từ vựng' },
    ]" :key="s.l" class="border-l-4 border-brand-100 pl-4">
      <p class="text-4xl font-extrabold text-brand-600">{{ s.n }}</p>
      <p class="text-sm text-muted">{{ s.l }}</p>
    </div>
  </section>

  <!-- Cách học: mỗi tính năng là một "trạm" trên hành trình -->
  <section class="container-page pb-16">
    <p class="mb-2 text-xs font-bold tracking-widest text-accent-dark uppercase">Hành trình</p>
    <h2 class="mb-8 text-3xl font-extrabold">Cách học</h2>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
      <RouterLink v-for="(f, i) in features" :key="f.title" :to="f.to"
        class="group overflow-hidden rounded-3xl border border-line bg-white transition hover:-translate-y-1 hover:shadow-xl">
        <div class="relative h-36 overflow-hidden">
          <img :src="f.img" alt="" class="size-full object-cover transition duration-500 group-hover:scale-105" />
          <span class="absolute top-3 left-3 rounded-full bg-white/90 px-2.5 py-1 text-xs font-bold text-brand-700">Trạm {{ i + 1 }} · {{ f.place }}</span>
        </div>
        <div class="p-5">
          <p class="mb-1.5 font-bold group-hover:text-brand-700">{{ f.title }}</p>
          <p class="text-sm text-muted">{{ f.text }}</p>
        </div>
      </RouterLink>
    </div>
  </section>
</template>

