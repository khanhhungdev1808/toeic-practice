<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Word } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { clozeCandidates, pickCloze, splitTokens } from '@/lib/reading'
import { I } from '@/lib/tmIcons'
import { saveWordStatus } from '@/lib/words'
import { useAuthStore } from '@/stores/auth'

/**
 * "Ôn từ trong bài" của Part 7 (markup gốc qYgelG_*): che vài từ trong đoạn văn, gợi ý chữ cái đầu,
 * người học gõ lại rồi bấm Kiểm tra. Từ sai có trong kho từ vựng thì lưu được vào sổ từ (trạng thái "đang học").
 * Không cần dữ liệu riêng: từ bị che chọn ngay từ đoạn văn, ưu tiên từ có trong kho (API /words/lookup).
 */
const props = defineProps<{ text: string }>()
const auth = useAuthStore()

const bank = ref<Map<string, Word>>(new Map())
const hidden = ref<string[]>([])
const ready = ref(false)
const typed = ref<string[]>([])
const checked = ref(false)
const shown = ref(false)
const savedCount = ref(0)

onMounted(async () => {
  const cands = clozeCandidates(props.text)
  try {
    const { data } = await api.post('/words/lookup', { words: cands.slice(0, 300) })
    bank.value = new Map((data.data as Word[]).map((w) => [w.word.toLowerCase(), w]))
  } catch { /* lỗi mạng: vẫn che từ, chỉ không lưu được */ }
  hidden.value = pickCloze(cands, new Set(bank.value.keys()))
  typed.value = hidden.value.map(() => '')
  ready.value = true
})

/** Chia đoạn văn thành dòng, mỗi dòng thành mẩu; chỉ che lần xuất hiện đầu tiên của mỗi từ */
const lines = computed(() => {
  const used = new Set<string>()
  return props.text.split('\n').map((line) =>
    splitTokens(line).map((t) => {
      const i = hidden.value.indexOf(t)
      if (i < 0 || used.has(t)) return { text: t, blank: -1 }
      used.add(t)
      return { text: t, blank: i }
    }),
  )
})

const isRight = (i: number) => typed.value[i]!.trim().toLowerCase() === hidden.value[i]
const score = computed(() => hidden.value.filter((_, i) => isRight(i)).length)
/** Từ sai lưu được: có trong kho và người học đã đăng nhập */
const savable = computed(() => hidden.value.filter((w, i) => !isRight(i) && bank.value.has(w)))

function check() {
  checked.value = true
}
async function save() {
  const list = savable.value
  await Promise.all(list.map((w) => saveWordStatus(bank.value.get(w)!, 'learning')))
  savedCount.value = list.length
}
function retry() {
  typed.value = hidden.value.map(() => '')
  checked.value = shown.value = false
  savedCount.value = 0
}
</script>

<template>
  <div class="qYgelG_cloze">
    <p v-if="!ready" class="qYgelG_loading">Đang chọn từ để ôn...</p>
    <template v-else>
      <p class="qYgelG_hint">Gõ lại {{ hidden.length }} từ bị che (đã gợi ý chữ cái đầu), rồi bấm Kiểm tra.</p>
      <div class="qYgelG_text">
        <div v-for="(line, li) in lines" :key="li" :style="line.length ? '' : 'height: 0.6em'">
          <template v-for="(tok, ti) in line" :key="ti">
            <span v-if="tok.blank < 0">{{ tok.text }}</span>
            <span v-else-if="checked && (isRight(tok.blank) || shown)" class="qYgelG_answer" :class="isRight(tok.blank) ? 'qYgelG_right' : 'qYgelG_wrong'">{{ tok.text }}</span>
            <input
              v-else v-model="typed[tok.blank]" class="qYgelG_blank" :class="{ qYgelG_wrong: checked }" :placeholder="`${tok.text[0]}…`"
              :aria-label="`Từ bị che bắt đầu bằng ${tok.text[0]}`" autocapitalize="off" autocomplete="off" spellcheck="false"
              :style="{ width: `${tok.text.length + 2}ch` }" @keydown.enter.prevent="check"
            />
          </template>
        </div>
      </div>
      <div class="qYgelG_actions">
        <button v-if="!checked" type="button" class="qYgelG_primary" @click="check"><TmIcon :d="I.check" :size="16" /> Kiểm tra</button>
        <template v-else>
          <span class="qYgelG_score">Đúng {{ score }}/{{ hidden.length }}</span>
          <button v-if="score < hidden.length && !shown" type="button" class="qYgelG_secondary" @click="shown = true">Xem đáp án</button>
          <span v-if="savedCount" class="qYgelG_saved">Đã lưu {{ savedCount }} từ, xem lại trong Từ vựng</span>
          <button v-else-if="auth.isLoggedIn && savable.length" type="button" class="qYgelG_primary" @click="save">Lưu {{ savable.length }} từ sai vào sổ từ</button>
          <button type="button" class="qYgelG_secondary" @click="retry"><TmIcon :d="I.rotate" :size="16" /> Làm lại</button>
        </template>
      </div>
    </template>
  </div>
</template>
