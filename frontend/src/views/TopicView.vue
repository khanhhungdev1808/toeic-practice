<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api/client'
import type { Topic, Word, WordStatus } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import { useAsync } from '@/composables/useAsync'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './learn/LearnTabs.vue'

const route = useRoute()
const auth = useAuthStore()
const topic = ref<Topic | null>(null)
const words = ref<Word[]>([])
const mode = ref<'list' | 'cards'>('list')
const onlyNotKnown = ref(false)

const { loading, error, run } = useAsync(async () => {
  const { data } = await api.get(`/topics/${route.params.slug}/words`)
  words.value = data.data
  topic.value = data.topic
  document.title = `${data.topic.name} | Từ vựng TOEIC`
})
onMounted(run)

const knownCount = computed(() => words.value.filter((w) => w.status === 'known').length)
const deck = computed(() => onlyNotKnown.value ? words.value.filter((w) => w.status !== 'known') : words.value)

// --- Flashcard ---
const cardIndex = ref(0)
const flipped = ref(false)
const card = computed(() => deck.value[cardIndex.value])

function speak(text: string) {
  // dùng giọng đọc có sẵn của trình duyệt (Web Speech API)
  const u = new SpeechSynthesisUtterance(text)
  u.lang = 'en-US'
  speechSynthesis.cancel()
  speechSynthesis.speak(u)
}

async function mark(word: Word, status: Exclude<WordStatus, null>) {
  word.status = status // cập nhật giao diện ngay, không chờ API
  if (auth.isLoggedIn) await api.put(`/words/${word.id}/progress`, { status })
}

async function answerCard(status: 'learning' | 'known') {
  if (!card.value) return
  const w = card.value
  flipped.value = false
  if (!onlyNotKnown.value || status !== 'known') cardIndex.value++
  await mark(w, status)
  if (cardIndex.value >= deck.value.length) cardIndex.value = 0
}
</script>

<template>
  <LearnTabs />
  <div class="">
    <LoadingState :loading="loading" :error="error">
      <template v-if="topic">
        <RouterLink to="/tu-vung" class="text-sm text-fg2 hover:text-ink">← Tất cả chủ đề</RouterLink>
        <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
          <div>
            <h1 class="text-4xl font-extrabold tracking-tight">{{ topic.name }}</h1>
            <p class="text-fg2">{{ words.length }} từ · {{ auth.isLoggedIn ? `đã thuộc ${knownCount}` : 'đăng nhập để lưu tiến độ' }}</p>
          </div>
          <div class="flex gap-1 rounded-2xl border border-border bg-white p-1">
            <button class="rounded-lg px-4 py-2" :class="mode === 'list' ? 'bg-brand-600 text-white' : 'text-fg2'" @click="mode = 'list'">Bảng từ</button>
            <button class="rounded-lg px-4 py-2" :class="mode === 'cards' ? 'bg-brand-600 text-white' : 'text-fg2'" @click="mode = 'cards'; cardIndex = 0">Flashcard</button>
          </div>
        </div>

        <!-- Bảng từ -->
        <div v-if="mode === 'list'" class="panel mt-6 overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b border-border bg-app text-fg2">
              <tr><th class="px-4 py-3">Từ</th><th class="px-4 py-3">Nghĩa</th><th class="hidden px-4 py-3 md:table-cell">Ví dụ</th><th class="px-4 py-3" /></tr>
            </thead>
            <tbody class="divide-y divide-line">
              <tr v-for="w in words" :key="w.id" :class="w.status === 'known' ? 'bg-emerald-50/50' : ''">
                <td class="px-4 py-3">
                  <button class="font-semibold hover:text-brand-700" title="Nghe phát âm" @click="speak(w.word)">{{ w.word }} 🔊</button>
                  <p class="text-xs text-fg2">{{ w.ipa }} · {{ w.pos }} · {{ w.band }}+</p>
                </td>
                <td class="px-4 py-3">{{ w.meaning }}</td>
                <td class="hidden px-4 py-3 text-fg2 italic md:table-cell">{{ w.example }}</td>
                <td class="px-4 py-3 text-right">
                  <button v-if="auth.isLoggedIn" class="rounded-lg px-2 py-1 text-xs font-semibold"
                    :class="w.status === 'known' ? 'bg-emerald-100 text-emerald-700' : 'bg-sunken text-fg2'"
                    @click="mark(w, w.status === 'known' ? 'learning' : 'known')">{{ w.status === 'known' ? '✓ Đã thuộc' : 'Đánh dấu thuộc' }}</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Flashcard -->
        <div v-else class="mx-auto mt-8 max-w-xl">
          <label class="mb-4 flex items-center gap-2 text-sm text-fg2"><input v-model="onlyNotKnown" type="checkbox" @change="cardIndex = 0" /> Chỉ học từ chưa thuộc</label>
          <div v-if="card">
            <button class="panel grid min-h-72 w-full place-items-center p-8 text-center transition hover:border-brand-500" @click="flipped = !flipped">
              <div v-if="!flipped">
                <p class="text-4xl font-extrabold">{{ card.word }}</p>
                <p class="mt-2 text-fg2">{{ card.ipa }} · {{ card.pos }}</p>
                <p class="mt-6 text-xs text-fg2">Bấm để lật thẻ</p>
              </div>
              <div v-else>
                <p class="text-2xl font-bold text-brand-700">{{ card.meaning }}</p>
                <p class="mt-4 text-fg2 italic">{{ card.example }}</p>
              </div>
            </button>
            <div class="mt-4 flex items-center justify-between text-sm text-fg2">
              <button @click="speak(card.word)">🔊 Nghe</button>
              <span>{{ cardIndex + 1 }}/{{ deck.length }}</span>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3">
              <button class="btn-ghost" @click="answerCard('learning')">Chưa nhớ</button>
              <button class="btn-teal" @click="answerCard('known')">Đã thuộc ✓</button>
            </div>
          </div>
          <p v-else class="panel p-8 text-center">🎉 Bạn đã thuộc hết từ trong chủ đề này!</p>
        </div>
      </template>
    </LoadingState>
  </div>
</template>
