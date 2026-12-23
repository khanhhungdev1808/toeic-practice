<script setup lang="ts">
import { CornerDownLeft, Search } from 'lucide-vue-next'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '@/api/client'
import type { Test, Topic } from '@/api/types'
import { ADMIN_NAV, NAV } from '@/components/shell/navItems'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

/**
 * Hộp "Tìm nhanh" (Ctrl/⌘ + K): gõ để nhảy tới trang, đề thi hoặc chủ đề từ vựng.
 * Danh sách đề/chủ đề chỉ tải ở lần mở đầu tiên.
 */
const open = defineModel<boolean>('open', { required: true })
const router = useRouter()
const auth = useAuthStore()
const query = ref('')
const active = ref(0)
const input = ref<HTMLInputElement>()
const tests = ref<Test[]>([])
const topics = ref<Topic[]>([])
let loaded = false

const extraPages = [
  { to: '/hoc/flashcard', label: 'Flashcard từ vựng' },
  { to: '/hoc/quiz', label: 'Quiz từ vựng' },
  { to: '/hoc/ban-tu', label: 'Bắn từ vựng' },
  { to: '/hoc/tra-tu', label: 'Tra từ' },
  { to: '/hoc/bai-hoc', label: 'Bài học theo Part' },
  { to: '/hoc/ngu-phap', label: 'Ngữ pháp' },
  { to: '/hoc/meo-thi', label: 'Mẹo thi' },
  { to: '/hoc/so-tay', label: 'Sổ tay câu sai' },
  { to: '/try', label: 'Làm thử 5 câu Part 5' },
  { to: '/ngan-hang', label: 'Ngân hàng Part 5' },
]

/** Bỏ dấu tiếng Việt để gõ "de thi" vẫn ra "Đề thi" */
const plain = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase()

const results = computed(() => {
  const q = plain(query.value.trim())
  const nav = auth.isAdmin ? [...NAV, ADMIN_NAV] : NAV
  const all = [
    ...nav.map((n) => ({ to: n.to, label: n.label, group: 'Trang', icon: n.icon })),
    ...extraPages.map((p) => ({ ...p, group: 'Trang', icon: I.book })),
    ...tests.value.map((t) => ({ to: `/de-thi/${t.slug}`, label: t.title, group: 'Đề thi', icon: I.fileText })),
    ...topics.value.map((t) => ({ to: `/tu-vung/${t.slug}`, label: `${t.name} · ${t.words_count} từ`, group: 'Chủ đề từ vựng', icon: I.book })),
  ]
  return (q ? all.filter((r) => plain(r.label).includes(q)) : all.slice(0, 16)).slice(0, 40)
})
watch(query, () => (active.value = 0))

watch(open, async (v) => {
  if (!v) return
  query.value = ''
  await nextTick()
  input.value?.focus()
  if (!loaded) {
    loaded = true
    const [t, tp] = await Promise.all([api.get('/tests'), api.get('/topics')])
    tests.value = t.data.data
    topics.value = tp.data.data
  }
})

function go(i = active.value) {
  const r = results.value[i]
  if (!r) return
  open.value = false
  router.push(r.to)
}

function onKey(e: KeyboardEvent) {
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault()
    open.value = !open.value
  } else if (open.value) {
    if (e.key === 'Escape') open.value = false
    if (e.key === 'ArrowDown') { e.preventDefault(); active.value = Math.min(active.value + 1, results.value.length - 1) }
    if (e.key === 'ArrowUp') { e.preventDefault(); active.value = Math.max(active.value - 1, 0) }
    if (e.key === 'Enter') go()
  }
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <Teleport to="body">
    <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
      <div v-if="open" class="fixed inset-0 z-[60] grid place-items-start bg-fg/40 px-4 pt-[12vh] backdrop-blur-sm" @click.self="open = false">
        <div class="mx-auto w-full max-w-xl overflow-hidden rounded-3xl border border-border bg-surface shadow-[var(--shadow-lift)]">
          <div class="flex items-center gap-3 border-b border-border px-5 py-4">
            <Search class="size-5 text-fg2" />
            <input ref="input" v-model="query" class="flex-1 bg-transparent text-lg outline-none" placeholder="Tìm trang, đề thi, chủ đề..." />
            <kbd class="rounded-md border border-border bg-app px-1.5 py-0.5 text-xs text-fg2">Esc</kbd>
          </div>
          <ul class="max-h-[55vh] overflow-y-auto p-2">
            <template v-for="(r, i) in results" :key="r.to + r.label">
              <li v-if="i === 0 || results[i - 1]!.group !== r.group" class="px-3 pt-3 pb-1 text-xs font-bold tracking-wider text-fg2 uppercase">{{ r.group }}</li>
              <li>
                <button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left"
                  :class="i === active ? 'bg-brand-50 text-brand-700' : 'hover:bg-hover'"
                  @mouseenter="active = i" @click="go(i)">
                  <!-- icon là chuỗi path SVG (giống sidebar), không phải component Vue -->
                  <TmIcon :d="r.icon" :size="18" class="shrink-0 opacity-70" />
                  <span class="flex-1 truncate">{{ r.label }}</span>
                  <CornerDownLeft v-if="i === active" class="size-4 opacity-60" />
                </button>
              </li>
            </template>
            <li v-if="!results.length" class="px-3 py-8 text-center text-fg2">Không tìm thấy kết quả.</li>
          </ul>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
