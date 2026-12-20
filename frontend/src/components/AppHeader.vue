<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import AppLogo from '@/components/AppLogo.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const open = ref(false)

const links = [
  { to: '/de-thi', label: 'Đề thi thử' },
  { to: '/ngan-hang', label: 'Ngân hàng Part 5' },
  { to: '/tu-vung', label: 'Từ vựng' },
  { to: '/try', label: 'Thử 5 câu' },
]

async function logout() {
  await auth.logout()
  router.push('/')
}
</script>

<template>
  <header class="sticky top-0 z-30 border-b border-line bg-cream/90 backdrop-blur">
    <div class="container-page flex h-16 items-center justify-between gap-4">
      <AppLogo />

      <nav class="hidden items-center gap-1 md:flex">
        <RouterLink
          v-for="l in links" :key="l.to" :to="l.to"
          class="rounded-lg px-3 py-2 text-sm font-medium text-muted hover:text-ink"
          active-class="!text-brand-700 bg-brand-50"
        >{{ l.label }}</RouterLink>
      </nav>

      <div class="hidden items-center gap-2 md:flex">
        <template v-if="auth.isLoggedIn">
          <RouterLink v-if="auth.isAdmin" to="/admin" class="text-sm font-medium text-muted hover:text-ink">Quản trị</RouterLink>
          <RouterLink to="/tien-do" class="btn-outline !py-2 text-sm">{{ auth.user?.name }}</RouterLink>
          <button class="text-sm text-muted hover:text-ink" @click="logout">Đăng xuất</button>
        </template>
        <template v-else>
          <RouterLink to="/login" class="text-sm font-medium text-muted hover:text-ink">Đăng nhập</RouterLink>
          <RouterLink to="/register" class="btn-primary !py-2 text-sm">Đăng ký miễn phí</RouterLink>
        </template>
      </div>

      <button class="md:hidden" aria-label="Mở menu" @click="open = !open">
        <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
      </button>
    </div>

    <div v-if="open" class="border-t border-line bg-white md:hidden" @click="open = false">
      <div class="container-page flex flex-col py-2">
        <RouterLink v-for="l in links" :key="l.to" :to="l.to" class="py-2">{{ l.label }}</RouterLink>
        <template v-if="auth.isLoggedIn">
          <RouterLink to="/tien-do" class="py-2">Tiến độ của tôi</RouterLink>
          <RouterLink v-if="auth.isAdmin" to="/admin" class="py-2">Quản trị</RouterLink>
          <button class="py-2 text-left" @click="logout">Đăng xuất</button>
        </template>
        <template v-else>
          <RouterLink to="/login" class="py-2">Đăng nhập</RouterLink>
          <RouterLink to="/register" class="py-2">Đăng ký</RouterLink>
        </template>
      </div>
    </div>
  </header>
</template>
