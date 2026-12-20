<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue'

/** Khung chung cho trang Đăng nhập / Đăng ký, thiết kế kiểu "vé khởi hành": tranh bên trái, form bên phải */
defineProps<{ eyebrow: string; title: string; subtitle: string }>()

const benefits = ['Lưu tiến độ và xem lại câu sai.', 'Làm đề thi thử 200 câu có chấm điểm.', 'Học từ vựng theo chủ đề bằng flashcard.']
</script>

<template>
  <div class="relative min-h-[calc(100vh-4rem)] overflow-hidden bg-[radial-gradient(circle_at_80%_20%,#dff3ee,transparent_55%)] py-10">
    <div class="container-page">
      <div class="mx-auto grid max-w-5xl overflow-hidden rounded-[2rem] bg-white shadow-[0_30px_80px_-30px_rgba(15,118,110,0.35)] md:grid-cols-[1fr_1.05fr]">
        <!-- Nửa trái: phần "cuống vé" có tranh -->
        <div class="ticket-stub relative hidden min-h-[560px] flex-col overflow-hidden bg-gradient-to-b from-[#86d3cf] via-[#b9e4dc] to-[#e9f5ee] md:flex">
          <div class="relative z-10 p-10">
            <p class="mb-6 text-xs font-bold tracking-[0.25em] text-[#0b3b36] uppercase">🎫 Vé khởi hành</p>
            <p class="text-5xl leading-[1.05] font-extrabold tracking-tight text-[#0b3b36]">Học TOEIC.<br />Đi khắp Việt Nam.</p>
            <!-- máy bay giấy bay vòng -->
            <svg class="mt-8 w-full max-w-sm text-[#0b3b36]/60" viewBox="0 0 320 70" fill="none">
              <path d="M4 60c40-10 90-14 130-8 30 4 40-30 22-38-20-8-30 24-4 34 40 14 90-6 150-40" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
              <path d="M290 6l24-4-12 22-4-9-8-9z" fill="#fff" stroke="#0b3b36" stroke-width="1.5" stroke-linejoin="round" />
            </svg>
          </div>
          <img src="/landing/ha-long.svg" alt="" class="absolute inset-x-0 bottom-0 h-[62%] w-full object-cover object-[70%_50%]" />
          <img src="/landing/junk-boat.svg" alt="" class="float absolute bottom-10 left-[30%] w-40 drop-shadow-xl" />
          <!-- con dấu tròn -->
          <div class="absolute bottom-6 left-6 grid size-24 place-items-center rounded-full border-2 border-dashed border-accent-dark bg-cream/90 text-center text-[11px] leading-tight font-extrabold tracking-widest text-accent-dark uppercase">
            Hạ Long<br />✦<br />2026
          </div>
        </div>

        <!-- Nửa phải: nội dung form -->
        <div class="p-8 md:p-12">
          <div class="mb-8 flex items-center justify-between">
            <AppLogo />
            <!-- mã vạch trang trí -->
            <div class="hidden h-8 gap-[3px] sm:flex" aria-hidden="true">
              <span v-for="i in 18" :key="i" class="bg-brand-700/70" :style="{ width: `${(i * 7) % 3 + 1}px` }" />
            </div>
          </div>
          <div class="mb-2 flex items-center justify-between">
            <p class="text-xs font-bold tracking-widest text-brand-700 uppercase">{{ eyebrow }}</p>
            <RouterLink to="/" class="text-sm font-semibold text-muted hover:text-ink">← Quay lại</RouterLink>
          </div>
          <h1 class="mb-2 text-4xl font-extrabold tracking-tight">{{ title }}</h1>
          <p class="mb-8 text-muted">{{ subtitle }}</p>

          <slot />

          <div class="mt-8 rounded-2xl bg-brand-50 p-5">
            <p class="mb-3 font-bold">Có tài khoản để làm gì?</p>
            <ul class="space-y-2 text-sm text-ink/80">
              <li v-for="b in benefits" :key="b" class="flex gap-2"><span class="font-bold text-emerald-600">✓</span>{{ b }}</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Đường răng cưa giữa cuống vé và thân vé: các chấm tròn màu trắng chạy dọc mép phải */
.ticket-stub::after {
  content: '';
  position: absolute;
  top: 0;
  right: -6px;
  bottom: 0;
  width: 12px;
  background: radial-gradient(circle, #fff 5px, transparent 5.5px) 0 0 / 12px 18px repeat-y;
  z-index: 20;
}
.float { animation: float 6s ease-in-out infinite; }
@keyframes float { 0%, 100% { transform: translateY(0) } 50% { transform: translateY(-8px) } }
</style>
