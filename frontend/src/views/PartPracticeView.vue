<script setup lang="ts">
import { ArrowLeft, ArrowRight, CircleCheck, Map, RotateCcw, Stamp } from 'lucide-vue-next'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api/client'
import type { Question, QuestionDetail, QuestionGroup } from '@/api/types'
import ChoiceList from '@/components/ChoiceList.vue'
import ExplanationBox from '@/components/ExplanationBox.vue'
import GroupBlock from '@/components/GroupBlock.vue'
import LoadingState from '@/components/LoadingState.vue'
import StemText from '@/components/StemText.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import { useAsync } from '@/composables/useAsync'
import { catLabel } from '@/lib/categories'
import { markDone } from '@/lib/daily'
import { partInfo } from '@/lib/places'
import { addStamp } from '@/lib/stamps'

/**
 * Luyện theo Part (và dạng câu): không tính giờ, chấm ngay từng câu.
 * Câu cùng một nhóm (đoạn hội thoại / đoạn văn) hiện chung trên một màn.
 */
const route = useRoute()
const part = computed(() => Number(route.params.part))
const info = computed(() => partInfo(part.value))
const category = computed(() => (route.query.category as string) || null)

const questions = ref<Question[]>([])
const results = ref<Record<number, { selected: string; correct: boolean; detail: QuestionDetail }>>({})
const screen = ref(0)
const finished = ref(false)

const { loading, error, run } = useAsync(async () => {
  const { data } = await api.get(`/practice/part/${part.value}`, {
    params: { category: category.value || undefined, size: route.query.size || undefined },
  })
  questions.value = data.data
  results.value = {}
  screen.value = 0
  finished.value = false
})
onMounted(run)
watch(() => route.fullPath, () => route.name === 'part-practice' && run())

/** Mỗi màn là 1 nhóm câu hoặc 1 câu lẻ */
const screens = computed(() => {
  const out: { group: QuestionGroup | null; items: { q: Question; n: number }[] }[] = []
  questions.value.forEach((q, i) => {
    const last = out[out.length - 1]
    if (q.group && last?.group?.id === q.group.id) last.items.push({ q, n: i + 1 })
    else out.push({ group: q.group ?? null, items: [{ q, n: i + 1 }] })
  })
  return out
})
const current = computed(() => screens.value[screen.value])
const screenDone = computed(() => current.value?.items.every(({ q }) => results.value[q.id]) ?? false)
/** Lời thoại / bản dịch của nhóm chỉ có sau khi chấm (lấy từ câu đã chấm đầu tiên) */
const reviewedGroup = computed(() => {
  const first = current.value?.items.map(({ q }) => results.value[q.id]?.detail.group).find(Boolean)
  return screenDone.value && first ? first : current.value?.group ?? null
})
const correctCount = computed(() => Object.values(results.value).filter((r) => r.correct).length)
const twoCol = computed(() => !!current.value?.group?.passage)

async function choose(q: Question, label: string) {
  if (results.value[q.id]) return
  const { data } = await api.post('/practice/check', { question_id: q.id, selected: label })
  results.value[q.id] = { selected: label, correct: data.correct, detail: data.question }
}

function next() {
  if (screen.value + 1 < screens.value.length) {
    screen.value++
    window.scrollTo({ top: 0, behavior: 'smooth' })
  } else {
    finished.value = true
    markDone('practice')
    addStamp(part.value)
  }
}
</script>

<template>
  <RouterLink to="/luyen-tap" class="mb-4 inline-flex items-center gap-1.5 font-semibold text-fg2 hover:text-fg"><ArrowLeft class="size-4" /> Luyện tập</RouterLink>

  <!-- Đầu trang -->
  <section class="relative mb-6 overflow-hidden rounded-[2rem] bg-teal-deep text-white">
    <img :src="info.img" alt="" class="absolute inset-y-0 right-0 hidden h-full w-1/2 object-cover [mask-image:linear-gradient(to_right,transparent,#000_45%)] sm:block" />
    <div class="relative p-7 sm:p-8">
      <p class="flex items-center gap-2 text-sm font-extrabold tracking-[.14em] text-gold uppercase"><Map class="size-4" />Part {{ part }} · {{ info.place }}</p>
      <h1 class="mt-2 text-3xl font-extrabold sm:text-4xl">{{ category ? catLabel(category) : info.name }}</h1>
      <p class="mt-1 text-white/80">{{ category ? `Part ${part} · ${info.name}` : info.desc }}</p>
      <div v-if="questions.length" class="mt-5 flex max-w-lg items-center gap-3">
        <div class="flex flex-1 gap-1">
          <span v-for="q in questions" :key="q.id" class="h-1.5 flex-1 rounded-full"
            :class="results[q.id] ? (results[q.id]!.correct ? 'bg-emerald-400' : 'bg-rose-400') : 'bg-white/25'" />
        </div>
        <span class="flex items-center gap-1 rounded-full bg-white/15 px-3 py-1 font-bold"><CircleCheck class="size-4" />{{ correctCount }}/{{ questions.length }}</span>
      </div>
    </div>
  </section>

  <LoadingState :loading="loading" :error="error">
    <EmptyState v-if="!questions.length" title="Chưa có câu nào cho mục này" text="Kho câu hỏi chưa có câu thuộc Part / dạng này. Hãy nhập thêm đề hoặc chọn dạng khác.">
      <RouterLink to="/hoc/bai-hoc" class="btn-teal">Chọn bài khác</RouterLink>
    </EmptyState>

    <!-- Kết thúc -->
    <div v-else-if="finished" class="panel mx-auto max-w-2xl overflow-hidden text-center">
      <img :src="info.img" alt="" class="h-44 w-full object-cover" />
      <div class="relative p-8">
        <span class="absolute -top-10 right-8 grid size-20 rotate-12 place-items-center rounded-full border-4 border-double border-accent-dark bg-[#fff8ef] text-accent-dark shadow-lg"><Stamp class="size-8" /></span>
        <p class="eyebrow">Đã nhận dấu trạm {{ info.place }}</p>
        <p class="mt-2 text-5xl font-extrabold">{{ correctCount }}/{{ questions.length }}</p>
        <p class="mt-1 text-lg text-fg2">câu đúng · {{ Math.round((100 * correctCount) / questions.length) }}%</p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
          <button class="btn-teal" @click="run"><RotateCcw class="size-5" /> Luyện lượt mới</button>
          <RouterLink to="/hoc/bai-hoc" class="btn-ghost">Chọn dạng khác</RouterLink>
          <RouterLink to="/hom-nay" class="btn-ghost">Về Hôm nay</RouterLink>
        </div>
      </div>
    </div>

    <!-- Màn câu hỏi -->
    <template v-else-if="current">
      <div class="grid items-start gap-6" :class="twoCol ? 'xl:grid-cols-2' : ''">
        <GroupBlock v-if="reviewedGroup" :group="reviewedGroup" :range="`Màn ${screen + 1}/${screens.length}`"
          :class="twoCol ? 'xl:sticky xl:top-6 xl:max-h-[calc(100vh-3rem)] xl:overflow-auto' : ''" />
        <div class="space-y-5">
          <article v-for="{ q, n } in current.items" :key="q.id" class="panel space-y-4 p-6 sm:p-7">
            <div class="flex items-center gap-2">
              <span class="text-lg font-bold">Câu {{ n }}</span>
              <span v-if="q.category" class="tag">{{ catLabel(q.category) }}</span>
              <span v-if="results[q.id]" class="ml-auto font-bold" :class="results[q.id]!.correct ? 'text-emerald-600' : 'text-rose-600'">{{ results[q.id]!.correct ? 'Chính xác!' : 'Chưa đúng' }}</span>
            </div>
            <img v-if="q.image_url" :src="q.image_url" alt="" class="max-h-80 rounded-2xl border border-border" />
            <audio v-if="q.audio_url" :key="q.audio_url" :src="q.audio_url" controls class="w-full" />
            <StemText v-if="q.stem" :text="q.stem" />
            <p v-else-if="q.part <= 2" class="text-fg2">Nghe audio và chọn đáp án phù hợp nhất.</p>
            <ChoiceList :choices="q.choices" :selected="results[q.id]?.selected" :answer="results[q.id]?.detail.answer" @select="(l) => choose(q, l)" />
            <ExplanationBox v-if="results[q.id]" :question="results[q.id]!.detail" />
          </article>
          <div class="flex items-center justify-between">
            <button class="btn-ghost" :disabled="screen === 0" @click="screen--"><ArrowLeft class="size-5" /> Trước</button>
            <button class="btn-teal" :disabled="!screenDone" :title="screenDone ? '' : 'Trả lời hết các câu trên màn này'" @click="next">
              {{ screen + 1 < screens.length ? 'Tiếp theo' : 'Hoàn thành' }} <ArrowRight class="size-5" />
            </button>
          </div>
        </div>
      </div>
    </template>
  </LoadingState>
</template>
