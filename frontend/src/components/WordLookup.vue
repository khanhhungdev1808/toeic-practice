<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api/client'
import type { Word } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'
import { speak } from '@/lib/words'
import { useAuthStore } from '@/stores/auth'

/** Nhấp đúp vào một từ tiếng Anh bất kỳ để tra nghĩa (markup gốc u3j9Mq_*) */
type Result = {
  word: string
  ipa: string | null
  senses: { pos: string; meanings: string[]; example: string | null }[]
  card: Word | null
  ready: boolean
}

const auth = useAuthStore()
const route = useRoute()
const query = ref('')
const result = ref<Result | null>(null)
const loading = ref(false)
const failed = ref(false)
const saving = ref(false)
const position = ref({ top: 0, left: 0, above: false, maxHeight: 480 })
const card = ref<HTMLElement>()

/** Gộp kho từ TOEIC và từ điển lớn thành một bản tóm tắt ngắn: nghĩa chính, vài nghĩa khác, một ví dụ */
const view = computed(() => {
  const r = result.value
  if (!r || (!r.card && !r.senses.length)) return null
  const [first, ...rest] = r.senses
  const main = r.card?.meaning ?? first?.meanings[0] ?? ''
  const others = [
    ...(first?.meanings.slice(r.card ? 0 : 1, r.card ? 2 : 3) ?? []),
    // loại từ khác chỉ lấy một nghĩa đầu, ghi rõ loại để khỏi lẫn
    ...rest.slice(0, 2).map((s) => `${s.pos ? `(${s.pos}) ` : ''}${s.meanings[0]}`),
  ].filter((m) => m !== main)
  return { pos: first?.pos || r.card?.pos, main, others, example: r.card?.example || first?.example }
})

const close = () => (query.value = '')

async function lookup() {
  const asked = query.value
  loading.value = true
  failed.value = false
  result.value = null
  try {
    const { data } = await api.get('/dictionary', { params: { word: asked } })
    if (query.value === asked) result.value = data.data // người dùng có thể đã bấm sang từ khác
  } catch {
    if (query.value === asked) failed.value = true
  } finally {
    if (query.value === asked) loading.value = false
  }
}

function onDoubleClick(e: MouseEvent) {
  const target = e.target as HTMLElement
  if (target.closest('input, textarea, select, [contenteditable], .u3j9Mq_popoverCard')) return
  const selection = window.getSelection()
  const word = selection?.toString().trim() ?? ''
  // Chỉ nhận một từ tiếng Anh; chữ tiếng Việt có dấu sẽ không khớp
  if (!selection?.rangeCount || !/^[A-Za-z][A-Za-z'’-]{0,39}$/.test(word)) return

  const rect = selection.getRangeAt(0).getBoundingClientRect()
  const above = rect.bottom + 300 > window.innerHeight && rect.top > window.innerHeight - rect.bottom
  const center = rect.left + rect.width / 2
  position.value = {
    top: window.scrollY + (above ? rect.top - 10 : rect.bottom + 10),
    left: window.scrollX + center,
    above,
    // không cho popup tràn khỏi màn hình: dài hơn thì cuộn bên trong
    maxHeight: Math.max(160, (above ? rect.top : window.innerHeight - rect.bottom) - 20),
  }
  // Đặt theo MÉP TRÁI (không dùng transform: hiệu ứng mở của CSS gốc kết thúc ở transform none, popup sẽ nhảy).
  // Bề rộng do CSS quyết định nên đợi vẽ xong mới đo, trước khi trình duyệt kịp hiển thị.
  nextTick(() => {
    const width = card.value?.offsetWidth ?? 320
    position.value.left = window.scrollX + Math.min(Math.max(center - width / 2, 8), document.documentElement.clientWidth - width - 8)
  })
  query.value = word.replace('’', "'")
  lookup()
}

async function save() {
  if (!result.value) return
  saving.value = true
  try {
    result.value.card = (await api.post('/dictionary/save', { word: result.value.word })).data.data
  } catch {
    failed.value = true
  } finally {
    saving.value = false
  }
}

const onKey = (e: KeyboardEvent) => e.key === 'Escape' && close()
const onOutside = (e: MouseEvent) => !card.value?.contains(e.target as Node) && close()

onMounted(() => {
  document.addEventListener('dblclick', onDoubleClick)
  document.addEventListener('mousedown', onOutside)
  document.addEventListener('keydown', onKey)
})
onUnmounted(() => {
  document.removeEventListener('dblclick', onDoubleClick)
  document.removeEventListener('mousedown', onOutside)
  document.removeEventListener('keydown', onKey)
})
watch(() => route.fullPath, close)
</script>

<template>
  <Teleport to="body">
    <!-- Khung 0×0 đặt tại điểm neo; thẻ bám mép trên hoặc mép dưới của khung nên mở lên trên cũng không cần biết chiều cao -->
    <div v-if="query" style="position: absolute; width: 0; height: 0" :style="{ top: `${position.top}px`, left: `${position.left}px` }">
    <div ref="card" role="dialog" :aria-label="`Tra từ: ${query}`" data-measured="1" class="u3j9Mq_popoverCard" :style="{ left: 0, transform: 'none', top: position.above ? 'auto' : 0, bottom: position.above ? 0 : 'auto', maxHeight: `${position.maxHeight}px` }">
      <div class="u3j9Mq_header">
        <div class="u3j9Mq_wordInfo">
          <span class="u3j9Mq_wordText">{{ result?.word ?? query }}</span>
          <span v-if="result?.ipa" class="u3j9Mq_ipaText">/{{ result.ipa }}/</span>
        </div>
        <div class="u3j9Mq_headerActions">
          <button type="button" class="u3j9Mq_accentAudioBtn" title="Phát âm Anh–Mỹ (US)" @click="speak(result?.word ?? query, 'en-US')"><TmIcon :d="I.volume" :size="13" /><span>US</span></button>
          <button type="button" class="u3j9Mq_accentAudioBtn" title="Phát âm Anh–Anh (UK)" @click="speak(result?.word ?? query, 'en-GB')"><TmIcon :d="I.volume" :size="13" /><span>UK</span></button>
          <button type="button" class="u3j9Mq_closeBtn" title="Đóng (Esc)" aria-label="Đóng tra cứu từ vựng" @click="close"><TmIcon :d="I.x" :size="14" /></button>
        </div>
      </div>

      <div class="u3j9Mq_body">
        <div v-if="loading" class="u3j9Mq_loadingSkeleton"><div class="u3j9Mq_skeletonLineShort" /><div class="u3j9Mq_skeletonLine" /></div>
        <p v-else-if="failed" class="u3j9Mq_meaningText">Không tra được. <button type="button" class="u3j9Mq_retryLookupBtn" @click="lookup">Thử lại</button></p>
        <template v-else-if="result">
          <template v-if="view">
            <div class="u3j9Mq_tagsRow">
              <span v-if="view.pos" class="u3j9Mq_posBadge">{{ view.pos }}</span>
              <span v-if="result.card?.topic" class="u3j9Mq_bandBadge">{{ result.card.topic.name }}</span>
            </div>
            <div class="u3j9Mq_meaningMain">{{ view.main }}</div>
            <ul v-if="view.others.length" class="u3j9Mq_meaningList">
              <li v-for="m in view.others" :key="m" class="u3j9Mq_meaningAlt">{{ m }}</li>
            </ul>
            <p v-if="view.example" class="u3j9Mq_exampleText">“{{ view.example }}”</p>
          </template>
          <p v-if="!result.card && !result.senses.length" class="u3j9Mq_meaningText">
            {{ result.ready ? 'Không tìm thấy từ này trong từ điển.' : 'Chưa nạp từ điển. Chạy: php artisan dictionary:import' }}
          </p>
        </template>
      </div>

      <div v-if="result && (result.card || result.senses.length)" class="u3j9Mq_footer">
        <template v-if="auth.isLoggedIn">
          <button type="button" class="u3j9Mq_saveFlashcardBtn" :class="{ u3j9Mq_savedActive: result.card?.status }" :disabled="saving || !!result.card?.status" @click="save">
            <TmIcon :d="result.card?.status ? I.check : I.plus" :size="14" /> {{ result.card?.status ? 'Đã có trong Flashcards' : saving ? 'Đang lưu…' : 'Lưu vào Flashcards' }}
          </button>
        </template>
        <RouterLink v-else class="u3j9Mq_savedLink" :to="{ path: '/login', query: { redirect: route.fullPath } }">Đăng nhập để lưu vào Flashcards</RouterLink>
      </div>
    </div>
    </div>
  </Teleport>
</template>
