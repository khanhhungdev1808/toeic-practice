<script setup lang="ts">
import { Bookmark, Columns2, Lock, Trophy, Volume2 } from 'lucide-vue-next'
import { computed, onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Mistake, QuestionGroup, Word } from '@/api/types'
import ChoiceList from '@/components/ChoiceList.vue'
import ExplanationBox from '@/components/ExplanationBox.vue'
import GroupBlock from '@/components/GroupBlock.vue'
import LoadingState from '@/components/LoadingState.vue'
import StemText from '@/components/StemText.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import SceneHero from '@/components/ui/SceneHero.vue'
import SegTabs from '@/components/ui/SegTabs.vue'
import { catLabel } from '@/lib/categories'
import { markDone, timeAgo } from '@/lib/daily'
import { SCENES } from '@/lib/places'
import { saveWordStatus, speak } from '@/lib/words'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'

/** Sổ tay: làm lại câu đã sai trong đề thi, và xem các từ đang học */
const auth = useAuthStore()
const tab = ref<'mistakes' | 'words'>('mistakes')
const mistakes = ref<Mistake[]>([])
const partCounts = ref<Record<string, number>>({})
const part = ref<number | null>(null)
const words = ref<Word[]>([])
const retry = ref<Record<number, string>>({})
const limit = ref(10)
const loading = ref(false)
const error = ref<string | null>(null)

async function load() {
  if (!auth.isLoggedIn) return
  loading.value = true
  try {
    if (tab.value === 'mistakes') {
      const { data } = await api.get('/me/mistakes', { params: { part: part.value || undefined } })
      mistakes.value = data.data
      if (!part.value) partCounts.value = data.parts
    } else {
      words.value = (await api.get('/words', { params: { status: 'learning', per_page: 100 } })).data.data
    }
  } catch (e) {
    error.value = String(e)
  } finally {
    loading.value = false
  }
}
onMounted(load)
watch([tab, part], () => { limit.value = 10; load() })

const totalMistakes = computed(() => Object.values(partCounts.value).reduce((s, n) => s + n, 0))
const shown = computed(() => mistakes.value.slice(0, limit.value))

/** Khi làm lại, ẩn lời thoại và bản dịch của nhóm câu cho tới khi đã chọn đáp án */
const groupFor = (q: Mistake): QuestionGroup | null => (q.group ? (retry.value[q.id] ? q.group : { ...q.group, transcript: undefined, translation: undefined }) : null)

function pick(q: Mistake, label: string) {
  retry.value[q.id] = label
  markDone('notebook')
}
</script>

<template>
  <LearnTabs />

  <SceneHero variant="postcard" :img="SCENES.hoiAn.img" place="Phố cổ Hội An" min-h="260px" img-pos="65% 50%">
    <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">Sổ tay của bạn</h1>
    <p class="mt-3 text-lg text-fg2">Làm lại câu từng sai trước khi đọc lời giải, ôn các từ còn đang học.</p>
    <div class="mt-6 flex flex-wrap gap-3">
      <RouterLink to="/hoc/meo-thi" class="btn-ghost"><Bookmark class="size-5" /> Mẹo đã lưu</RouterLink>
      <RouterLink to="/hoc/flashcard" class="btn-ghost"><Columns2 class="size-5" /> Ôn từ bằng Flashcard</RouterLink>
    </div>
  </SceneHero>

  <EmptyState v-if="!auth.isLoggedIn" class="mt-6" :icon="Lock" title="Đăng nhập để dùng Sổ tay" text="Sổ tay ghi lại các câu bạn làm sai trong đề thi và các từ bạn đánh dấu đang học.">
    <RouterLink :to="{ name: 'login', query: { redirect: '/hoc/so-tay' } }" class="btn-teal">Đăng nhập</RouterLink>
    <RouterLink to="/register" class="btn-ghost">Tạo tài khoản</RouterLink>
  </EmptyState>

  <template v-else>
    <div class="mt-6 flex justify-center">
      <SegTabs v-model="tab" :items="[{ value: 'mistakes', label: `Câu sai (${totalMistakes})`, icon: Trophy }, { value: 'words', label: 'Từ đang học', icon: Columns2 }]" />
    </div>

    <LoadingState :loading="loading && !mistakes.length && !words.length" :error="error">
      <!-- Câu sai -->
      <template v-if="tab === 'mistakes'">
        <div v-if="totalMistakes" class="mt-6 flex flex-wrap gap-2">
          <button class="rounded-full border px-4 py-2" :class="!part ? 'border-brand-600 bg-brand-600 font-bold text-white' : 'border-border bg-white'" @click="part = null">Tất cả {{ totalMistakes }}</button>
          <button v-for="(n, p) in partCounts" :key="p" class="rounded-full border px-4 py-2" :class="part === Number(p) ? 'border-brand-600 bg-brand-600 font-bold text-white' : 'border-border bg-white'" @click="part = Number(p)">Part {{ p }} · {{ n }}</button>
        </div>
        <EmptyState v-if="!mistakes.length && !loading" class="mt-6" title="Chưa có câu sai nào cần ôn" text="Câu nào bạn chọn sai khi làm đề thi sẽ tự vào đây. Nếu lần sau làm đúng, câu đó tự rời sổ tay.">
          <RouterLink to="/de-thi" class="btn-teal">Làm một đề thi</RouterLink>
          <RouterLink to="/hom-nay" class="btn-ghost">Về trang Hôm nay</RouterLink>
        </EmptyState>
        <div class="mt-6 space-y-5">
          <article v-for="q in shown" :key="q.id" class="panel space-y-4 p-6">
            <div class="flex flex-wrap items-center gap-2">
              <span class="tag-teal">Part {{ q.part }}</span>
              <span v-if="q.category" class="tag">{{ catLabel(q.category) }}</span>
              <span class="ml-auto text-sm text-fg2">{{ q.test }} · {{ timeAgo(q.answered_at) }}</span>
            </div>
            <GroupBlock v-if="groupFor(q)" :group="groupFor(q)!" />
            <img v-if="q.image_url" :src="q.image_url" alt="" class="max-h-72 rounded-2xl border border-border" />
            <audio v-if="q.audio_url" :src="q.audio_url" controls class="w-full" />
            <StemText v-if="q.stem" :text="q.stem" />
            <ChoiceList :choices="q.choices" :selected="retry[q.id]" :answer="retry[q.id] ? q.answer : null" @select="(l) => pick(q, l)" />
            <template v-if="retry[q.id]">
              <p class="font-bold" :class="retry[q.id] === q.answer ? 'text-emerald-600' : 'text-rose-600'">
                {{ retry[q.id] === q.answer ? 'Lần này đúng rồi!' : 'Vẫn chưa đúng.' }} <span class="font-normal text-fg2">Lần trước bạn chọn ({{ q.selected }}).</span>
              </p>
              <ExplanationBox :question="q" />
            </template>
            <p v-else class="text-sm text-fg2">Chọn lại đáp án để xem lời giải.</p>
          </article>
        </div>
        <div v-if="mistakes.length > limit" class="mt-6 text-center"><button class="btn-ghost" @click="limit += 10">Xem thêm câu</button></div>
      </template>

      <!-- Từ đang học -->
      <template v-else>
        <EmptyState v-if="!words.length && !loading" class="mt-6" title="Chưa có từ nào cần ôn" text="Từ nào bạn trả lời sai khi học sẽ tự vào đây để ôn lại đúng lúc.">
          <RouterLink to="/hoc/flashcard" class="btn-teal">Học từ vựng mới</RouterLink>
        </EmptyState>
        <div class="mt-6 grid gap-3 md:grid-cols-2">
          <div v-for="w in words" :key="w.id" class="panel flex items-center gap-4 p-5">
            <button class="grid size-11 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700" @click="speak(w.word)"><Volume2 class="size-5" /></button>
            <div class="min-w-0 flex-1"><p class="text-lg font-bold">{{ w.word }} <span class="font-mono text-sm font-normal text-fg2">{{ w.ipa }}</span></p><p class="truncate text-fg2">{{ w.meaning }}</p></div>
            <button class="btn-pill" :class="w.status === 'known' ? '!bg-brand-600 !text-white' : ''" @click="saveWordStatus(w, 'known')">{{ w.status === 'known' ? 'Đã thuộc ✓' : 'Đã thuộc' }}</button>
          </div>
        </div>
      </template>
    </LoadingState>
  </template>
</template>
