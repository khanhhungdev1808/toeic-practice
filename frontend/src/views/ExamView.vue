<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router'
import { api, errorMessage } from '@/api/client'
import type { Attempt, Question } from '@/api/types'
import ChoiceList from '@/components/ChoiceList.vue'
import AppLogo from '@/components/AppLogo.vue'
import GroupBlock from '@/components/GroupBlock.vue'
import LoadingState from '@/components/LoadingState.vue'
import StemText from '@/components/StemText.vue'

/**
 * Phòng thi:
 * - Gọi API bắt đầu lượt làm (hoặc làm tiếp lượt cũ chưa nộp).
 * - Đồng hồ đếm ngược theo deadline của server (không tin đồng hồ máy người dùng).
 * - Đáp án lưu tạm vào localStorage để tải lại trang không mất bài.
 * - Hết giờ tự nộp.
 */
const route = useRoute()
const router = useRouter()

const attempt = ref<Attempt | null>(null)
const questions = ref<Question[]>([])
const answers = ref<Record<number, string>>({})
const flagged = ref<Set<number>>(new Set())
const index = ref(0)
const remaining = ref(0) // giây còn lại
const loading = ref(true)
const error = ref<string | null>(null)
const submitting = ref(false)
let clockOffset = 0 // chênh lệch giữa đồng hồ server và máy người dùng
let timer: number | undefined

const storageKey = computed(() => `attempt_${attempt.value?.id}_answers`)
const current = computed(() => questions.value[index.value])
const answeredCount = computed(() => Object.keys(answers.value).length)

/** "Câu 4–6" cho nhóm câu đang làm */
const groupRange = computed(() => {
  const gid = current.value?.group?.id
  if (!gid) return ''
  const idx = questions.value.flatMap((q, i) => (q.group?.id === gid ? [i + 1] : []))
  return `Câu ${idx[0]}–${idx[idx.length - 1]}`
})
/** Đoạn văn dài (Part 6, 7) thì chia 2 cột */
const twoColumns = computed(() => !!current.value?.group?.passage)

/** Phiếu trả lời chia theo Part: [{ part: 1, items: [{ q, i }] }, ...] */
const sheet = computed(() => {
  const out: { part: number; items: { q: Question; i: number }[] }[] = []
  questions.value.forEach((q, i) => {
    if (out[out.length - 1]?.part !== q.part) out.push({ part: q.part, items: [] })
    out[out.length - 1]!.items.push({ q, i })
  })
  return out
})

onMounted(async () => {
  try {
    const { data } = await api.post(`/tests/${route.params.slug}/attempts`)
    attempt.value = data.attempt
    questions.value = data.questions
    clockOffset = new Date(data.server_time).getTime() - Date.now()
    answers.value = JSON.parse(localStorage.getItem(storageKey.value) ?? '{}')
    tick()
    timer = window.setInterval(tick, 1000)
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
})

onBeforeUnmount(() => window.clearInterval(timer))

// lưu tạm mỗi khi chọn đáp án
watch(answers, (v) => localStorage.setItem(storageKey.value, JSON.stringify(v)), { deep: true })

// cảnh báo khi rời trang lúc chưa nộp
onBeforeRouteLeave(() => {
  if (attempt.value && !attempt.value.submitted_at && !submitting.value) {
    return window.confirm('Bạn chưa nộp bài. Rời phòng thi? (Đáp án đã chọn vẫn được lưu tạm)')
  }
})

function tick() {
  if (!attempt.value) return
  const now = Date.now() + clockOffset
  remaining.value = Math.max(0, Math.round((new Date(attempt.value.deadline_at).getTime() - now) / 1000))
  if (remaining.value === 0) submit(true)
}

const clock = computed(() => {
  const m = Math.floor(remaining.value / 60)
  const s = remaining.value % 60
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
})

function choose(label: string) {
  if (current.value) answers.value[current.value.id] = label
}

function toggleFlag() {
  const id = current.value!.id
  flagged.value.has(id) ? flagged.value.delete(id) : flagged.value.add(id)
}

async function submit(auto = false) {
  if (submitting.value || !attempt.value) return
  const left = questions.value.length - answeredCount.value
  if (!auto && !window.confirm(left ? `Còn ${left} câu chưa làm. Nộp bài?` : 'Nộp bài?')) return

  submitting.value = true
  window.clearInterval(timer)
  try {
    await api.post(`/attempts/${attempt.value.id}/submit`, { answers: answers.value })
    localStorage.removeItem(storageKey.value)
    router.replace(`/ket-qua/${attempt.value.id}`)
  } catch (e) {
    error.value = errorMessage(e)
    submitting.value = false
  }
}

// phím tắt: A-D để chọn, mũi tên để chuyển câu
function onKey(e: KeyboardEvent) {
  const k = e.key.toUpperCase()
  if (['A', 'B', 'C', 'D'].includes(k) && current.value?.choices.some((c) => c.label === k)) choose(k)
  if (e.key === 'ArrowRight' && index.value < questions.value.length - 1) index.value++
  if (e.key === 'ArrowLeft' && index.value > 0) index.value--
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <LoadingState :loading="loading" :error="error">
    <div v-if="attempt && current" class="min-h-screen bg-app text-fg">
      <!-- Thanh trên: tên đề, đồng hồ, nộp bài -->
      <header class="sticky top-0 z-20 border-b border-border bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-[72px] max-w-[1400px] items-center justify-between gap-4 px-4 sm:px-6">
          <div class="flex min-w-0 items-center gap-3"><AppLogo compact /><div class="min-w-0"><p class="truncate text-lg font-bold">{{ attempt.test?.title }}</p><p class="text-sm text-fg2">Đã làm {{ answeredCount }}/{{ questions.length }} câu</p></div></div>
          <div class="flex items-center gap-3">
            <span class="rounded-2xl px-4 py-2 font-mono text-xl font-bold tabular-nums"
              :class="remaining < 300 ? 'bg-rose-100 text-rose-700' : 'bg-sunken'">⏱ {{ clock }}</span>
            <button class="btn-teal !py-2.5" :disabled="submitting" @click="submit()">{{ submitting ? 'Đang nộp…' : 'Nộp bài' }}</button>
          </div>
        </div>
      </header>

      <div class="mx-auto grid w-full max-w-[1400px] gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[1fr_300px]">
        <!-- Câu hỏi -->
        <section class="grid gap-5" :class="twoColumns ? 'xl:grid-cols-2' : ''">
          <GroupBlock v-if="current.group" :group="current.group" :range="groupRange" :class="twoColumns ? 'xl:sticky xl:top-24 xl:max-h-[calc(100vh-8rem)] xl:overflow-auto' : ''" />

          <div class="panel h-fit space-y-5 p-6 sm:p-7">
            <div class="flex items-center justify-between">
              <p class="text-lg font-bold">Câu {{ index + 1 }} <span class="font-normal text-fg2">/ {{ questions.length }}</span> <span class="tag-teal ml-2">Part {{ current.part }}</span></p>
              <button class="text-sm" :class="flagged.has(current.id) ? 'font-semibold text-accent-dark' : 'text-fg2'" @click="toggleFlag">
                {{ flagged.has(current.id) ? '★ Đã đánh dấu' : '☆ Đánh dấu xem lại' }}
              </button>
            </div>
            <img v-if="current.image_url" :src="current.image_url" alt="" class="max-h-80 rounded-2xl border border-border" />
            <audio v-if="current.audio_url" :key="current.audio_url" :src="current.audio_url" controls class="w-full" />
            <p v-if="current.passage" class="whitespace-pre-line rounded-2xl bg-paper p-5 leading-relaxed">{{ current.passage }}</p>
            <StemText v-if="current.stem" :text="current.stem" />
            <p v-else-if="current.part <= 2" class="text-fg2">Nghe audio và chọn đáp án đúng.</p>
            <ChoiceList :choices="current.choices" :selected="answers[current.id]" @select="choose" />
            <div class="flex justify-between pt-2">
              <button class="btn-ghost" :disabled="index === 0" @click="index--">← Câu trước</button>
              <button class="btn-ghost" :disabled="index === questions.length - 1" @click="index++">Câu sau →</button>
            </div>
            <p class="text-xs text-fg2">Mẹo: bấm phím A–D để chọn, ← → để chuyển câu.</p>
          </div>
        </section>

        <!-- Bảng câu hỏi (phiếu trả lời) -->
        <aside class="panel h-fit p-5 lg:sticky lg:top-24">
          <p class="mb-3 font-bold">Phiếu trả lời · đã làm {{ answeredCount }}/{{ questions.length }}</p>
          <div class="max-h-[60vh] space-y-3 overflow-auto pr-1">
            <div v-for="block in sheet" :key="block.part">
              <p class="mb-1.5 text-xs font-bold tracking-wide text-fg2 uppercase">Part {{ block.part }}</p>
              <div class="grid grid-cols-6 gap-1.5">
                <button v-for="{ q, i } in block.items" :key="q.id"
                  class="relative aspect-square rounded-xl text-xs font-semibold transition"
                  :class="[i === index ? 'ring-2 ring-brand-600' : '', answers[q.id] ? 'bg-brand-600 text-white' : 'bg-sunken hover:bg-brand-50']"
                  @click="index = i">
                  {{ i + 1 }}
                  <span v-if="flagged.has(q.id)" class="absolute -top-1 -right-1 size-2.5 rounded-full bg-accent" />
                </button>
              </div>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </LoadingState>
</template>
