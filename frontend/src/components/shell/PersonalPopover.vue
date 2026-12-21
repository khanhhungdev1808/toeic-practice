<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useAppearance } from '@/composables/useAppearance'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

/**
 * Menu bánh răng ở chân sidebar (markup gốc wtheXG_*): hồ sơ, chế độ tối, màu chủ đề nhanh,
 * link tới cài đặt giao diện đầy đủ, đăng xuất. Hiện cạnh sidebar, đóng khi bấm ra ngoài hoặc Esc.
 * Bỏ dòng "Nâng cấp gói Pro" của bản gốc vì app này không có gói trả phí.
 */
const props = defineProps<{ left: number }>()
const emit = defineEmits<{ close: [] }>()
const auth = useAuthStore()
const router = useRouter()
const { state, isDark, accents } = useAppearance()

// Bản gốc chỉ cho chọn nhanh 4 màu, đủ 8 màu nằm ở trang Tài khoản > Giao diện
const quick = accents.filter((a) => ['evergreen', 'dark-green', 'cobalt', 'crimson'].includes(a.key))
const accentName = computed(() => accents.find((a) => a.key === state.accent)?.name)
const dark = computed(() => isDark())
const toggleDark = () => (state.theme = dark.value ? 'light' : 'dark')

const el = ref<HTMLElement | null>(null)
function onDoc(e: MouseEvent) {
  // Bỏ qua chính nút bánh răng (nút tự bật/tắt), chỉ đóng khi bấm ra ngoài cả hai
  const t = e.target as HTMLElement
  if (!el.value?.contains(t) && !t.closest('[data-personal-trigger]')) emit('close')
}
const onKey = (e: KeyboardEvent) => e.key === 'Escape' && emit('close')
onMounted(() => { document.addEventListener('mousedown', onDoc); document.addEventListener('keydown', onKey) })
onUnmounted(() => { document.removeEventListener('mousedown', onDoc); document.removeEventListener('keydown', onKey) })

async function logout() {
  emit('close')
  await auth.logout()
  router.push('/')
}
const go = (to: string) => { emit('close'); router.push(to) }
</script>

<template>
  <div ref="el" class="wtheXG_popover" role="dialog" aria-label="Cài đặt cá nhân và tài khoản" :style="{ left: `${props.left}px`, bottom: '14px', maxHeight: 'calc(100vh - 28px)' }">
    <a class="wtheXG_row" href="/tai-khoan" @click.prevent="go(auth.isLoggedIn ? '/tai-khoan' : '/login')">
      <span class="wtheXG_identity">
        <small>Hồ sơ năng lực</small>
        <strong>{{ auth.user?.name ?? 'Khách' }}</strong>
        <small>{{ auth.user?.email ?? 'Chưa đăng nhập · tiến độ chưa được lưu' }}</small>
      </span>
      <TmIcon :d="I.chevronRight" />
    </a>
    <div class="wtheXG_group">
      <button type="button" class="wtheXG_row" role="switch" :aria-checked="dark" @click="toggleDark">
        <TmIcon :d="I.moon" :size="18" />Chế độ tối
        <span aria-hidden="true" class="wtheXG_switch" :class="{ wtheXG_switchOn: dark }"><span class="wtheXG_switchKnob" /></span>
      </button>
      <details>
        <summary class="wtheXG_row"><TmIcon :d="I.palette" :size="18" />Màu chủ đề<small>{{ accentName }}</small><TmIcon :d="I.chevronRight" /></summary>
        <div class="wtheXG_themeGrid" role="group" aria-label="Chọn nhanh màu chủ đề">
          <button v-for="a in quick" :key="a.key" type="button" class="wtheXG_themeBtn" :aria-pressed="state.accent === a.key" :aria-label="`Màu chủ đề ${a.name}`" :title="a.name" @click="state.accent = a.key">
            <span class="wtheXG_themeOrb" :style="{ backgroundColor: a.swatch }"><TmIcon v-if="state.accent === a.key" :d="I.check" :size="13" :sw="2.5" /></span>
          </button>
        </div>
      </details>
      <a class="wtheXG_row" href="/tai-khoan#giao-dien" @click.prevent="go('/tai-khoan#giao-dien')">Cài đặt giao diện <TmIcon :d="I.chevronRight" /></a>
    </div>
    <button v-if="auth.isLoggedIn" type="button" class="wtheXG_row" @click="logout"><TmIcon :d="I.logOut" :size="18" />Đăng xuất</button>
    <a v-else class="wtheXG_row" href="/login" @click.prevent="go('/login')">Đăng nhập để lưu tiến độ</a>
  </div>
</template>
