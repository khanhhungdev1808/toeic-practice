<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue'
</script>

<template>
  <footer class="mt-16 border-t border-line bg-white">
    <div class="container-page grid gap-8 py-10 sm:grid-cols-3">
      <div>
        <AppLogo />
        <p class="mt-3 text-sm text-muted">Dự án học tập: luyện thi TOEIC với Laravel API + Vue 3.</p>
      </div>
      <div class="text-sm">
        <p class="mb-2 font-semibold">Luyện tập</p>
        <ul class="space-y-1 text-muted">
          <li><RouterLink to="/de-thi" class="hover:text-ink">Đề thi thử</RouterLink></li>
          <li><RouterLink to="/ngan-hang" class="hover:text-ink">Ngân hàng Part 5</RouterLink></li>
          <li><RouterLink to="/try" class="hover:text-ink">Làm thử 5 câu</RouterLink></li>
        </ul>
      </div>
      <div class="text-sm">
        <p class="mb-2 font-semibold">Học</p>
        <ul class="space-y-1 text-muted">
          <li><RouterLink to="/tu-vung" class="hover:text-ink">Từ vựng theo chủ đề</RouterLink></li>
          <li><RouterLink to="/tien-do" class="hover:text-ink">Tiến độ của tôi</RouterLink></li>
        </ul>
      </div>
    </div>
  </footer>
</template>
