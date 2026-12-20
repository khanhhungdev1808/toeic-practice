<script setup lang="ts">
import { ArrowLeft, ArrowRight, LogIn, Menu, Search, X } from 'lucide-vue-next'
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import AppLogo from '@/components/AppLogo.vue'
import QuickSearch from '@/components/shell/QuickSearch.vue'
import { ADMIN_NAV, NAV } from '@/components/shell/navItems'
import { useAuthStore } from '@/stores/auth'

/**
 * Khung chung của app sau khi vào học: sidebar trái cố định + vùng nội dung.
 * - Màn hình lớn: sidebar 260px, có thể thu gọn còn icon (nhớ trong localStorage).
 * - Màn hình nhỏ: thanh trên cùng + menu trượt từ trái.
 */
const auth = useAuthStore()
const route = useRoute()

const collapsed = ref(localStorage.getItem('sidebar_collapsed') === '1')
watch(collapsed, (v) => localStorage.setItem('sidebar_collapsed', v ? '1' : '0'))
const drawer = ref(false)
const searchOpen = ref(false)
watch(() => route.fullPath, () => (drawer.value = false))

const items = computed(() => (auth.isAdmin ? [...NAV, ADMIN_NAV] : NAV))
const isActive = (match: string[]) => match.some((m) => route.path === m || route.path.startsWith(m + '/'))
const initial = computed(() => (auth.user?.name ?? 'K').trim().charAt(0).toUpperCase())
const isMac = navigator.platform.toLowerCase().includes('mac')
</script>

<template>
  <div class="min-h-screen bg-app text-fg">
    <!-- ===== Sidebar (màn hình lớn) và menu trượt (màn hình nhỏ) ===== -->
    <div v-if="drawer" class="fixed inset-0 z-40 bg-fg/40 backdrop-blur-[2px] lg:hidden" @click="drawer = false" />
    <aside
      class="fixed inset-y-0 left-0 z-50 flex flex-col border-r border-border bg-[#fbfcfc] transition-all duration-300"
      :class="[collapsed ? 'lg:w-[92px]' : 'lg:w-[280px]', drawer ? 'w-[280px] translate-x-0' : 'w-[280px] -translate-x-full lg:translate-x-0']"
    >
      <div class="flex items-center justify-between px-6 pt-6 pb-5">
        <AppLogo :compact="collapsed && !drawer" />
        <button class="rounded-lg p-1 text-fg2 lg:hidden" aria-label="Đóng menu" @click="drawer = false"><X class="size-5" /></button>
      </div>

      <div class="px-4">
        <button
          class="flex w-full items-center gap-2.5 rounded-2xl border border-border bg-white px-3.5 py-2.5 text-left text-fg2 transition hover:border-brand-500"
          :class="collapsed && !drawer ? 'lg:justify-center' : ''" @click="searchOpen = true"
        >
          <Search class="size-[18px] shrink-0" />
          <template v-if="!collapsed || drawer">
            <span class="flex-1 text-[15px]">Tìm nhanh...</span>
            <kbd class="rounded-md border border-border bg-app px-1.5 py-0.5 text-xs font-semibold">{{ isMac ? '⌘' : 'Ctrl' }}K</kbd>
          </template>
        </button>
      </div>

      <nav class="mt-5 flex-1 space-y-1.5 overflow-y-auto px-4">
        <RouterLink
          v-for="item in items" :key="item.to" :to="item.to" :title="item.label"
          class="flex items-center gap-3.5 rounded-2xl px-4 py-3.5 text-[1.05rem] transition"
          :class="[
            isActive(item.match) ? 'bg-brand-600 font-bold text-white shadow-[0_8px_18px_-8px_#0f766e]' : 'text-fg hover:bg-hover',
            collapsed && !drawer ? 'lg:justify-center lg:px-0' : '',
          ]"
        >
          <component :is="item.icon" class="size-[22px] shrink-0" :stroke-width="isActive(item.match) ? 2.2 : 1.8" />
          <span v-if="!collapsed || drawer">{{ item.label }}</span>
        </RouterLink>
      </nav>

      <!-- Người dùng -->
      <div class="mx-4 mb-4 border-t border-border pt-4">
        <div class="flex items-center gap-3 rounded-2xl px-2 py-1.5" :class="collapsed && !drawer ? 'lg:flex-col' : ''">
          <RouterLink :to="auth.isLoggedIn ? '/tai-khoan' : '/login'" class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 font-bold text-brand-700">
            {{ auth.isLoggedIn ? initial : 'K' }}
          </RouterLink>
          <RouterLink v-if="!collapsed || drawer" :to="auth.isLoggedIn ? '/tai-khoan' : '/login'" class="min-w-0 flex-1 leading-tight">
            <p class="truncate font-bold">{{ auth.user?.name ?? 'Khách' }}</p>
            <p class="truncate text-sm text-fg2">{{ auth.isLoggedIn ? 'Cài đặt cá nhân' : 'Đăng nhập để lưu tiến độ' }}</p>
          </RouterLink>
          <button class="hidden rounded-lg p-1.5 text-fg2 hover:bg-hover lg:block" :title="collapsed ? 'Mở rộng menu' : 'Thu gọn menu'" @click="collapsed = !collapsed">
            <component :is="collapsed ? ArrowRight : ArrowLeft" class="size-5" />
          </button>
        </div>
      </div>
    </aside>

    <!-- ===== Thanh trên cho màn hình nhỏ ===== -->
    <header class="sticky top-0 z-30 flex items-center justify-between border-b border-border bg-app/90 px-4 py-3 backdrop-blur lg:hidden">
      <button class="rounded-xl p-2 hover:bg-hover" aria-label="Mở menu" @click="drawer = true"><Menu class="size-6" /></button>
      <AppLogo compact />
      <button class="rounded-xl p-2 hover:bg-hover" aria-label="Tìm nhanh" @click="searchOpen = true"><Search class="size-6" /></button>
    </header>

    <!-- ===== Nội dung ===== -->
    <div class="transition-all duration-300" :class="collapsed ? 'lg:pl-[92px]' : 'lg:pl-[280px]'">
      <div class="mx-auto w-full max-w-[1340px] px-4 pt-5 pb-16 sm:px-8 lg:px-12 lg:pt-8">
        <!-- Khách: nhắc đăng nhập để lưu tiến độ -->
        <div v-if="!auth.isLoggedIn" class="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-border pb-5 text-[15px] text-fg2">
          <p>Bạn đang xem với tư cách khách: làm thử được, nhưng tiến độ và điểm thi chỉ được lưu khi đăng nhập.</p>
          <RouterLink :to="{ name: 'login', query: { redirect: route.fullPath } }" class="btn-pill"><LogIn class="size-4" /> Đăng nhập</RouterLink>
        </div>
        <slot />
      </div>
    </div>

    <QuickSearch v-model:open="searchOpen" />
  </div>
</template>
