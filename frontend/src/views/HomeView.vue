<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import { api } from '@/api/client'
import HeroQuiz from '@/components/HeroQuiz.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const stats = ref({ tests: 0, words: 0, questions: 0, topics: 0 })

// Các cảnh minh hoạ cho hero, tự đổi sau mỗi 8 giây (bấm ⏸ để dừng)
const scenes = [
  { name: 'Vịnh Hạ Long', img: '/landing/ha-long.svg', pos: '70% 50%' },
  { name: 'Sa Pa', img: '/landing/journey/sa-pa.svg' },
  { name: 'Hội An', img: '/landing/journey/hoi-an.svg' },
  { name: 'Khuê Văn Các', img: '/landing/journey/khue-van.svg' },
  { name: 'Đà Lạt', img: '/landing/journey/da-lat.svg' },
  { name: 'Mũi Điện', img: '/landing/journey/mui-dien.svg' },
  { name: 'Miền Tây', img: '/landing/journey/delta.svg' },
]
const scene = ref(0)
const playing = ref(true)
let timer: ReturnType<typeof setInterval> | undefined

function nextScene() {
  scene.value = (scene.value + 1) % scenes.length
}
function togglePlay() {
  playing.value = !playing.value
}

onMounted(async () => {
  timer = setInterval(() => playing.value && nextScene(), 8000)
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
onUnmounted(() => clearInterval(timer))

const features = [
  { title: 'Đề thi có đồng hồ', text: 'Làm bài như phòng thi thật, tự nộp khi hết giờ, chấm điểm ngay.', to: '/de-thi', img: '/landing/journey/khue-van.svg', place: 'Hà Nội' },
  { title: 'Lời giải tiếng Việt', text: 'Mỗi câu có dịch nghĩa, phân tích, bẫy và mẹo giải nhanh.', to: '/ngan-hang', img: '/landing/journey/hoi-an.svg', place: 'Hội An' },
  { title: 'Flashcard từ vựng', text: 'Học theo 25 chủ đề, đánh dấu từ đã thuộc, lưu tiến độ.', to: '/tu-vung', img: '/landing/journey/da-lat.svg', place: 'Đà Lạt' },
  { title: 'Theo dõi tiến độ', text: 'Biết mình yếu dạng câu nào để ôn đúng chỗ.', to: '/tien-do', img: '/landing/journey/sa-pa.svg', place: 'Sa Pa' },
]
</script>

<template>
  <!-- Hero: chữ bên trái, tranh tràn nửa phải mờ dần vào nền kem -->
  <section class="relative overflow-hidden border-b border-line">
    <div class="absolute inset-y-0 right-0 hidden w-[60%] lg:block">
      <Transition name="fade" mode="out-in">
        <img :key="scene" :src="scenes[scene]!.img" alt="" class="size-full object-cover" :style="{ objectPosition: scenes[scene]!.pos ?? 'center' }" />
      </Transition>
      <!-- lớp phủ chuyển màu để chữ và thẻ câu hỏi bên trái luôn dễ đọc -->
      <div class="absolute inset-0 bg-gradient-to-r from-cream via-cream/30 to-transparent" />
      <img v-if="scene === 0" src="/landing/junk-boat.svg" alt="" class="float absolute bottom-[14%] left-[38%] w-44 drop-shadow-xl" />

      <!-- nút đổi cảnh -->
      <div class="absolute right-8 bottom-8 flex items-center gap-1 rounded-full bg-[#0b3b36]/85 p-1.5 pl-4 text-sm font-semibold text-white backdrop-blur">
        <span class="mr-2">📍 {{ scenes[scene]!.name }}</span>
        <button class="grid size-9 place-items-center rounded-full bg-white/10 hover:bg-white/20" title="Cảnh tiếp theo" @click="nextScene">↻</button>
        <button class="grid size-9 place-items-center rounded-full bg-white/10 hover:bg-white/20" :title="playing ? 'Dừng tự đổi cảnh' : 'Tự đổi cảnh'" @click="togglePlay">{{ playing ? '❚❚' : '▶' }}</button>
      </div>
    </div>

    <div class="container-page relative grid min-h-[640px] items-center py-14 lg:grid-cols-[minmax(0,620px)_1fr]">
      <div>
        <p class="mb-5 flex items-center gap-2 text-xs font-bold tracking-widest text-brand-700 uppercase">
          <span class="grid size-5 place-items-center rounded-full border-2 border-brand-600 text-[10px]">➤</span>
          Luyện thi TOEIC online miễn phí
        </p>
        <h1 class="text-5xl leading-[1.02] font-extrabold tracking-tight text-ink md:text-[4.25rem]">
          Học TOEIC.<br />
          <span class="relative inline-block text-brand-600">Đi khắp Việt Nam.
            <svg class="absolute -bottom-3 left-[30%] w-[70%]" viewBox="0 0 200 10" fill="none"><path d="M2 7c60-7 130-7 196 0" stroke="#f59e0b" stroke-width="4" stroke-linecap="round" /></svg>
          </span>
        </h1>
        <p class="mt-7 mb-6 flex items-center gap-2 text-sm text-muted">⏱ 5 phút · Part 5 · Không cần đăng nhập</p>
        <!-- màn hình nhỏ không có tranh tràn bên phải, hiện một dải tranh thay thế -->
        <img src="/landing/ha-long.svg" alt="Vịnh Hạ Long" class="mb-6 h-36 w-full rounded-3xl object-cover object-[70%_50%] lg:hidden" />

        <HeroQuiz />

        <div class="mt-6 flex flex-wrap items-center gap-5 text-sm font-semibold">
          <RouterLink :to="auth.isLoggedIn ? '/de-thi' : '/register'" class="text-brand-700 hover:underline">
            {{ auth.isLoggedIn ? 'Vào làm đề thi thử' : 'Tạo tài khoản miễn phí' }} ›
          </RouterLink>
          <RouterLink to="/tu-vung" class="text-muted hover:text-ink">Học từ vựng ›</RouterLink>
        </div>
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

<style scoped>
.float { animation: float 6s ease-in-out infinite; }
@keyframes float { 0%, 100% { transform: translateY(0) rotate(-1deg) } 50% { transform: translateY(-10px) rotate(1deg) } }
.fade-enter-active, .fade-leave-active { transition: opacity 0.6s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
