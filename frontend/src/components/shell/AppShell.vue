<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import LogoMark from '@/components/LogoMark.vue'
import PersonalPopover from '@/components/shell/PersonalPopover.vue'
import QuickSearch from '@/components/shell/QuickSearch.vue'
import { ADMIN_NAV, GEAR, NAV, type NavItem } from '@/components/shell/navItems'
import { quickSearchOpen } from '@/composables/useQuickSearch'
import { useAuthStore } from '@/stores/auth'

/**
 * Khung app sau khi vào học, dựng lại theo đúng HTML + CSS gốc của toeicmaster
 * (class cJzEcG_* là CSS module của sidebar gốc, nằm trong src/styles/tm.css).
 * - Màn hình ≥ 860px: sidebar cố định bên trái, kéo mép để đổi độ rộng, thu gọn còn icon.
 * - Màn hình nhỏ: thanh tiện ích trên cùng + thanh tab dưới đáy.
 * Độ rộng sidebar lưu vào biến CSS --sidebar-width trên <html>, .page-container tự chừa chỗ.
 */
const auth = useAuthStore()
const route = useRoute()

const COLLAPSED_W = 84
const width = ref(Number(localStorage.getItem('sidebar_width')) || 260)
const collapsed = ref(localStorage.getItem('sidebar_collapsed') === '1')
/** Menu bánh răng (cài đặt cá nhân, chế độ tối, màu chủ đề) */
const personalOpen = ref(false)
watch(() => route.fullPath, () => (personalOpen.value = false))
const resizing = ref(false)

function applyWidth() {
  document.documentElement.style.setProperty('--sidebar-width', `${collapsed.value ? COLLAPSED_W : width.value}px`)
}
watch([collapsed, width], () => {
  localStorage.setItem('sidebar_collapsed', collapsed.value ? '1' : '0')
  localStorage.setItem('sidebar_width', String(width.value))
  applyWidth()
})

// Kéo mép phải sidebar để đổi độ rộng (220–340px)
function startResize(e: PointerEvent) {
  if (collapsed.value) return
  resizing.value = true
  const move = (ev: PointerEvent) => (width.value = Math.min(340, Math.max(220, ev.clientX)))
  const up = () => {
    resizing.value = false
    window.removeEventListener('pointermove', move)
    window.removeEventListener('pointerup', up)
  }
  window.addEventListener('pointermove', move)
  window.addEventListener('pointerup', up)
  e.preventDefault()
}

const items = computed(() => (auth.isAdmin ? ADMIN_NAV : NAV))
// Thanh đáy điện thoại chỉ đủ 6 ô: admin mở Tài khoản bằng nút avatar ở thanh trên
const mobileItems = computed(() => (auth.isAdmin ? ADMIN_NAV.filter((i) => i.to !== '/tai-khoan') : NAV))
const home = computed(() => (auth.isAdmin ? '/admin' : '/hom-nay'))
const isActive = (item: NavItem) => route.path === item.to || item.match.some((m) => route.path === m || route.path.startsWith(m + '/'))
const initial = computed(() => (auth.user?.name ?? 'K').trim().charAt(0).toUpperCase())
const isMac = navigator.platform.toLowerCase().includes('mac')

onMounted(applyWidth)
onUnmounted(() => document.documentElement.style.removeProperty('--sidebar-width'))
</script>

<template>
  <!-- Thanh tiện ích trên cùng (chỉ hiện ở màn hình nhỏ) -->
  <nav aria-label="Tiện ích cá nhân" class="_7aUMNa_bar">
    <RouterLink class="_7aUMNa_brand" :to="home"><LogoMark :size="32" /><span class="_7aUMNa_brandName">TOEIC Practice</span></RouterLink>
    <div class="_7aUMNa_actions">
      <button type="button" class="_7aUMNa_iconBtn" aria-label="Tìm nhanh" @click="quickSearchOpen = true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" /></svg>
      </button>
      <button type="button" class="_7aUMNa_avatarBtn" data-personal-trigger aria-label="Mở cài đặt cá nhân và tài khoản" title="Cài đặt cá nhân" @click="personalOpen = !personalOpen">{{ initial }}</button>
    </div>
  </nav>

  <main class="page-container animate-fade-in">
    <div v-if="!auth.isLoggedIn" class="guest-banner">
      <span class="guest-banner-long">Bạn đang xem với tư cách khách: làm thử được, nhưng tiến độ và điểm thi chỉ được lưu khi đăng nhập.</span>
      <span class="guest-banner-short">Khách: tiến độ chưa được lưu.</span>
      <RouterLink :to="{ name: 'login', query: { redirect: route.fullPath } }">Đăng nhập</RouterLink>
    </div>
    <slot />
  </main>

  <nav aria-label="Menu chính" class="cJzEcG_navbar" :class="{ cJzEcG_collapsed: collapsed, cJzEcG_resizing: resizing }">
    <div class="cJzEcG_resizer" title="Kéo để thay đổi kích thước" @pointerdown="startResize" />
    <div class="cJzEcG_logoArea">
      <RouterLink :to="home" class="cJzEcG_logoIcon"><LogoMark /></RouterLink>
      <div class="cJzEcG_logoText">
        <span class="cJzEcG_brandName">TOEIC Practice</span>
        <span class="cJzEcG_brandSub">{{ auth.isAdmin ? 'Quản trị hệ thống' : 'Luyện thi TOEIC Nghe – Đọc' }}</span>
      </div>
    </div>

    <button type="button" class="cJzEcG_searchTrigger" :title="`Tìm kiếm hoặc mở nhanh (${isMac ? '⌘' : 'Ctrl+'}K)`" @click="quickSearchOpen = true">
      <div class="cJzEcG_searchTriggerLeft">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" /></svg>
        <span class="cJzEcG_searchTriggerText">Tìm nhanh...</span>
      </div>
      <kbd class="cJzEcG_searchShortcutBadge">{{ isMac ? '⌘K' : 'Ctrl K' }}</kbd>
    </button>

    <div class="cJzEcG_navGroups">
      <ul class="cJzEcG_navList">
        <li v-for="item in items" :key="item.to" class="cJzEcG_navItem">
          <RouterLink :to="item.to" class="cJzEcG_navLink" :class="{ cJzEcG_active: isActive(item) }" :title="item.label">
            <div class="cJzEcG_iconWrapper">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="item.icon" />
            </div>
            <span class="cJzEcG_label">{{ item.label }}</span>
            <div v-if="isActive(item)" class="cJzEcG_indicator" />
          </RouterLink>
        </li>
      </ul>
    </div>

    <!-- Thanh tab dưới đáy cho điện thoại -->
    <ul class="cJzEcG_mobileNavList">
      <li v-for="item in mobileItems" :key="item.to" class="cJzEcG_mobileNavItem">
        <RouterLink :to="item.to" class="cJzEcG_mobileNavLink" :class="{ cJzEcG_mobileActive: isActive(item) }">
          <div class="cJzEcG_mobileIconWrapper">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="item.icon" />
          </div>
          <span class="cJzEcG_mobileLabel">{{ item.label }}</span>
        </RouterLink>
      </li>
    </ul>

    <div class="cJzEcG_footerDock">
      <div class="cJzEcG_bottomArea">
        <button type="button" class="cJzEcG_personalBtn" data-personal-trigger aria-label="Cài đặt cá nhân và giao diện" :aria-expanded="personalOpen" title="Cài đặt cá nhân" @click="personalOpen = !personalOpen">
          <span class="cJzEcG_personalAvatar">{{ initial }}</span>
          <span class="cJzEcG_personalLabel">
            <strong>{{ auth.user?.name ?? 'Khách' }}</strong>
            <small>{{ auth.isLoggedIn ? 'Cài đặt cá nhân' : 'Đăng nhập để lưu tiến độ' }}</small>
          </span>
          <span class="cJzEcG_personalGear">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" v-html="GEAR" />
          </span>
        </button>
        <button type="button" class="cJzEcG_toggleBtn" :aria-label="collapsed ? 'Mở rộng menu' : 'Thu gọn menu'" :title="collapsed ? 'Mở rộng menu' : 'Thu gọn menu'" @click="collapsed = !collapsed">
          <div :style="{ transform: collapsed ? 'none' : 'rotate(180deg)', transition: 'transform 0.3s', display: 'flex' }">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
          </div>
        </button>
      </div>
    </div>
  </nav>

  <QuickSearch />
  <PersonalPopover v-if="personalOpen" :left="(collapsed ? COLLAPSED_W : width) + 12" @close="personalOpen = false" />
</template>
