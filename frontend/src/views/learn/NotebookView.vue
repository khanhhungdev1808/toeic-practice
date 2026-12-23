<script setup lang="ts">
import TourButton from '@/components/tour/TourButton.vue'
import { computed, onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Mistake, QuestionGroup, Word } from '@/api/types'
import GroupBlock from '@/components/GroupBlock.vue'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { catLabel } from '@/lib/categories'
import { markDone, timeAgo } from '@/lib/daily'
import { JOURNEY, partInfo } from '@/lib/places'
import { I } from '@/lib/tmIcons'
import { saveWordStatus, speak } from '@/lib/words'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'

/**
 * Sổ tay: dựng theo markup gốc (lớp Qjk8aq_*), dữ liệu là của mình:
 * - Tab "Câu sai": câu đã chọn sai trong đề thi (/me/mistakes). Khác bản gốc, đáp án đúng
 *   CHƯA hiện ngay: người học chọn lại trước, rồi mới thấy đúng/sai và lời giải.
 * - Tab "Từ vựng": các từ đang ở trạng thái "đang học".
 */
const auth = useAuthStore()
const tab = ref<'exam' | 'words'>('exam')
const mistakes = ref<Mistake[]>([])
const partCounts = ref<Record<string, number>>({})
const words = ref<Word[]>([])
const loading = ref(false)
const error = ref<string | null>(null)

async function load() {
  if (!auth.isLoggedIn) return
  loading.value = true
  error.value = null
  try {
    // Tải cả hai tab một lần để hero và số đếm trên tab luôn đúng
    const [m, w] = await Promise.all([
      api.get('/me/mistakes'),
      api.get('/words', { params: { status: 'learning', per_page: 100 } }),
    ])
    mistakes.value = m.data.data
    partCounts.value = m.data.parts
    dueCount.value = m.data.due
    words.value = w.data.data
  } catch (e) {
    error.value = String(e)
  } finally {
    loading.value = false
  }
}
onMounted(load)

/* ---------- Hộp Leitner của câu sai (lưu ở server, bảng mistake_reviews) ---------- */
const dueCount = ref(0)
const mastered = computed(() => mistakes.value.filter((q) => q.review.mastered).map((q) => q.id))
async function toggleMastered(id: number) {
  const q = mistakes.value.find((x) => x.id === id)
  if (!q) return
  q.review = (await api.put(`/me/mistakes/${id}`, { mastered: !q.review.mastered })).data
  dueCount.value = mistakes.value.filter((x) => x.review.due).length
}
/** "Ôn lại hôm nay" hoặc ngày đến hạn kế tiếp */
const nextLabel = (q: Mistake) => {
  if (q.review.mastered) return 'Đã nắm vững'
  if (q.review.due || !q.review.next_review_at) return 'Đến hạn ôn'
  return `Ôn lại ${new Date(q.review.next_review_at).toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit' })}`
}

/* ---------- Bộ lọc câu sai ---------- */
const status = ref<'open' | 'mastered' | 'all'>('open')
const category = ref('all')
const part = ref<number | null>(null)
const limit = ref(10)
watch([status, category, part], () => (limit.value = 10))

const open = computed(() => mistakes.value.filter((q) => !mastered.value.includes(q.id)))
const byStatus = computed(() => (status.value === 'open' ? open.value : status.value === 'mastered' ? mistakes.value.filter((q) => mastered.value.includes(q.id)) : mistakes.value))
const filtered = computed(() => byStatus.value.filter((q) => (category.value === 'all' || (q.category ?? 'other') === category.value) && (!part.value || q.part === part.value)))
const shown = computed(() => filtered.value.slice(0, limit.value))

/** Bảng "Vì sao bạn sai": gom câu đang cần ôn theo chủ điểm, mỗi dòng một màu như bản gốc */
const COLORS = ['rgb(99, 102, 241)', 'rgb(245, 158, 11)', 'rgb(239, 68, 68)', 'rgb(236, 72, 153)', 'rgb(6, 182, 212)', 'rgb(16, 185, 129)']
const causes = computed(() => {
  const map = new Map<string, number>()
  for (const q of open.value) map.set(q.category ?? 'other', (map.get(q.category ?? 'other') ?? 0) + 1)
  const rows = [...map.entries()].sort((a, b) => b[1] - a[1]).slice(0, 6)
  const max = Math.max(1, ...rows.map((r) => r[1]))
  return rows.map(([key, n], i) => ({ key, n, label: key === 'other' ? 'Khác' : catLabel(key), color: COLORS[i]!, width: Math.round((n / max) * 100) }))
})
const colorOf = (q: Mistake) => causes.value.find((c) => c.key === (q.category ?? 'other'))?.color ?? COLORS[0]
const toggleCause = (key: string) => (category.value = category.value === key ? 'all' : key)

/** Cột "hộp" trên hero: số mục theo từng khu vực của đề, cột cuối là từ vựng */
const shelf = computed(() => {
  const c = (parts: number[]) => open.value.filter((q) => parts.includes(q.part)).length
  const cols = [
    { label: 'Nghe P1–4', n: c([1, 2, 3, 4]) },
    { label: 'Part 5', n: c([5]) },
    { label: 'Part 6', n: c([6]) },
    { label: 'Part 7', n: c([7]) },
    { label: 'Từ vựng', n: words.value.length },
  ]
  const max = Math.max(1, ...cols.map((x) => x.n))
  return cols.map((x) => ({ ...x, h: Math.round((x.n / max) * 100) }))
})

const heroTitle = computed(() => (dueCount.value ? `${dueCount.value} câu sai đến hạn ôn hôm nay` : open.value.length ? `${open.value.length} câu sai trong sổ, chưa đến hạn ôn` : words.value.length ? `${words.value.length} từ đang học cần ôn` : 'Sổ tay đang trống'))
const heroSub = computed(() =>
  open.value.length
    ? 'Chọn lại đáp án trước khi xem lời giải. Đúng thì câu lên hộp và giãn lịch ôn (1, 2, 4, 7, 15 ngày); đúng ở hộp 5 là nắm vững. Sai thì về hộp 1.'
    : 'Câu bạn chọn sai khi làm đề và từ bạn đánh dấu đang học sẽ tự vào đây.',
)
const buddy = computed(() => {
  const top = causes.value[0]
  if (top) return `Bạn hay sai nhất ở ${top.label}: ${top.n} câu.`
  return words.value.length ? `Còn ${words.value.length} từ đang học, ôn bằng Flashcard sẽ nhanh hơn.` : 'Làm một đề thi, câu sai sẽ được ghi lại ở đây.'
})

/** Mã câu kiểu "orig_p5_001" là mã nội bộ: chỉ lấy số cuối để hiện "Câu 1" */
const qTitle = (q: Mistake) => `Câu ${Number(q.code?.match(/(\d+)$/)?.[1] ?? q.id)}`

/* ---------- Làm lại ngay trên thẻ ---------- */
const retry = ref<Record<number, string>>({})
const details = ref<Record<number, boolean>>({})
async function pick(q: Mistake, label: string) {
  if (retry.value[q.id]) return
  retry.value[q.id] = label
  details.value[q.id] = true
  markDone('notebook')
  // Server tự chấm lại và chuyển hộp: đúng lên 1 hộp, sai về hộp 1
  const { data } = await api.post(`/me/mistakes/${q.id}/review`, { selected: label })
  const { correct: _ignored, ...review } = data
  q.review = review
  dueCount.value = mistakes.value.filter((x) => x.review.due).length
}
const choiceClass = (q: Mistake, label: string) => {
  const r = retry.value[q.id]
  if (!r) return ''
  if (label === q.answer) return 'Qjk8aq_choiceCorrect'
  return label === r ? 'Qjk8aq_choiceWrong' : ''
}
/** Khi chưa chọn lại, ẩn lời thoại và bản dịch của nhóm câu để không lộ đáp án */
const groupFor = (q: Mistake): QuestionGroup | null => (q.group ? (retry.value[q.id] ? q.group : { ...q.group, transcript: undefined, translation: undefined }) : null)

/* ---------- Tab từ vựng ---------- */
const search = ref('')
const cover = ref(false)
const revealed = ref<Record<number, boolean>>({})
const wordOpen = ref<Record<number, boolean>>({})
const shownWords = computed(() => {
  const s = search.value.trim().toLowerCase()
  return s ? words.value.filter((w) => w.word.toLowerCase().includes(s) || w.meaning.toLowerCase().includes(s)) : words.value
})
async function markKnown(w: Word) {
  await saveWordStatus(w, 'known')
  words.value = words.value.filter((x) => x.id !== w.id)
}
</script>

<template>
  <LearnTabs />

  <div class="Qjk8aq_container">
    <!-- Bưu thiếp Hội An + hộp ôn tập (markup gốc) -->
    <div class="zbRorW_postcard" data-scene="hoi-an">
      <div class="zbRorW_cover">
        <div class="zbRorW_copy">
          <header class="Qjk8aq_hero">
            <div class="Qjk8aq_heroMain">
              <h1 class="Qjk8aq_heroTitle">{{ auth.isLoggedIn ? heroTitle : 'Sổ tay của bạn' }}</h1>
              <p class="Qjk8aq_heroSub">{{ auth.isLoggedIn ? heroSub : 'Đăng nhập để Sổ tay ghi lại câu bạn làm sai và từ bạn đang học.' }}</p>
              <div class="Qjk8aq_heroActions">
              <TourButton tour="notebook" class="s2VTia_launch" />
                <RouterLink class="Qjk8aq_secondaryBtn" to="/hoc/flashcard"><span>Ôn từ bằng Flashcard</span><TmIcon :d="I.arrowRight" :size="16" /></RouterLink>
                <RouterLink class="Qjk8aq_secondaryBtn" to="/hoc/meo-thi"><TmIcon :d="I.bookmark" :size="16" /><span>Mẹo đã lưu</span></RouterLink>
              </div>
            </div>
            <div v-if="auth.isLoggedIn" class="Qjk8aq_heroShelf">
              <div class="Qjk8aq_shelfHeading"><span>Sổ tay đang giữ</span><span class="Qjk8aq_shelfHint">số mục</span></div>
              <div class="Qjk8aq_shelf" aria-label="Số mục theo khu vực">
                <div v-for="(c, i) in shelf" :key="c.label" class="Qjk8aq_shelfCol">
                  <span class="Qjk8aq_shelfCount">{{ c.n }}</span>
                  <div class="Qjk8aq_shelfTrack"><div class="Qjk8aq_shelfFill" :data-box="i + 1" :style="{ height: `${c.h}%` }" /></div>
                  <span class="Qjk8aq_shelfLabel">{{ c.label }}</span>
                </div>
              </div>
            </div>
          </header>
        </div>
        <RouterLink class="zbRorW_view" to="/de-thi" aria-label="Làm một đề thi">
          <span class="zbRorW_landscape" :style="{ backgroundImage: `url(${JOURNEY[5]})` }" />
          <span class="zbRorW_location"><TmIcon :d="I.mapPin" :size="14" /> Phố cổ Hội An</span>
          <span class="zbRorW_postage" aria-hidden="true"><LogoMark :size="40" /></span>
          <span class="zbRorW_open">Làm một đề thi <TmIcon :d="I.chevronDown" /></span>
        </RouterLink>
      </div>
    </div>

    <!-- Chưa đăng nhập -->
    <div v-if="!auth.isLoggedIn" class="Qjk8aq_emptyState" style="margin-top: 20px">
      <span class="Qjk8aq_emptyIcon"><TmIcon :d="I.notebook" :size="32" /></span>
      <h2>Đăng nhập để dùng Sổ tay</h2>
      <p>Sổ tay ghi lại các câu bạn làm sai trong đề thi và các từ bạn đánh dấu đang học.</p>
      <div class="Qjk8aq_heroActions">
        <RouterLink class="Qjk8aq_primaryBtnSm" :to="{ name: 'login', query: { redirect: '/hoc/so-tay' } }"><span>Đăng nhập</span></RouterLink>
        <RouterLink class="Qjk8aq_secondaryBtn" to="/register"><span>Tạo tài khoản</span></RouterLink>
      </div>
    </div>

    <template v-else>
      <div class="KcxZ1G_wrap Qjk8aq_pageBuddy">
        <div class="lGcCRq_hint" role="status"><LogoMark :size="30" /><span>{{ buddy }}</span></div>
      </div>

      <div class="Qjk8aq_tabs" role="tablist" aria-label="Nội dung sổ tay">
        <button type="button" role="tab" class="Qjk8aq_tabBtn" :class="{ Qjk8aq_activeTab: tab === 'words' }" :aria-selected="tab === 'words'" @click="tab = 'words'">
          <TmIcon :d="I.volume" :size="16" /><span>Từ vựng</span><span v-if="words.length" class="Qjk8aq_tabCount">{{ words.length }}</span>
        </button>
        <button type="button" role="tab" class="Qjk8aq_tabBtn" :class="{ Qjk8aq_activeTab: tab === 'exam' }" :aria-selected="tab === 'exam'" @click="tab = 'exam'">
          <TmIcon :d="I.alertCircle" :size="16" /><span>Câu sai</span><span v-if="open.length" class="Qjk8aq_tabCount">{{ open.length }}</span>
        </button>
      </div>

      <div class="Qjk8aq_tabPanel" role="tabpanel">
        <div v-if="loading && !mistakes.length && !words.length" class="Qjk8aq_skeletonList"><div v-for="i in 3" :key="i" class="Qjk8aq_skeletonCard" /></div>
        <p v-else-if="error" class="Qjk8aq_mutedNote">Không tải được sổ tay: {{ error }}</p>

        <!-- ===== Tab câu sai ===== -->
        <section v-else-if="tab === 'exam'" class="Qjk8aq_listSection">
          <div v-if="!mistakes.length" class="Qjk8aq_emptyState">
            <span class="Qjk8aq_emptyIcon"><TmIcon :d="I.checkCircle" :size="32" /></span>
            <h2>Chưa có câu sai nào cần ôn</h2>
            <p>Câu nào bạn chọn sai khi làm đề thi sẽ tự vào đây. Nếu lần sau làm đúng, câu đó tự rời sổ tay.</p>
            <RouterLink class="Qjk8aq_primaryBtnSm" to="/de-thi"><TmIcon :d="I.play" :size="15" /><span>Làm một đề thi</span></RouterLink>
          </div>

          <div v-else class="Qjk8aq_examLayout">
            <section class="Qjk8aq_causePanel" aria-labelledby="cause-panel-title">
              <div class="Qjk8aq_causePanelHead">
                <h2 id="cause-panel-title" class="Qjk8aq_panelTitle"><TmIcon :d="I.target" :size="18" /> Bạn hay sai ở đâu</h2>
                <span class="Qjk8aq_panelHint">{{ open.length }} câu đang cần ôn · chạm một dòng để lọc</span>
              </div>
              <div class="Qjk8aq_causeRows">
                <button v-for="c in causes" :key="c.key" type="button" class="Qjk8aq_causeRow" :class="{ Qjk8aq_causeRowActive: category === c.key }" :aria-pressed="category === c.key" @click="toggleCause(c.key)">
                  <span class="Qjk8aq_causeName"><span class="Qjk8aq_causeSwatch" :style="{ background: c.color }" />{{ c.label }}</span>
                  <span class="Qjk8aq_causeBar"><span :style="{ width: `${c.width}%`, background: c.color }" /></span>
                  <span class="Qjk8aq_causeCount">{{ c.n }}</span>
                </button>
              </div>
            </section>

            <div class="Qjk8aq_filterPanel">
              <div class="Qjk8aq_segmented" role="group" aria-label="Trạng thái">
                <button type="button" class="Qjk8aq_segBtn" :class="{ Qjk8aq_segBtnActive: status === 'open' }" @click="status = 'open'">Cần ôn <span class="Qjk8aq_segCount">{{ open.length }}</span></button>
                <button type="button" class="Qjk8aq_segBtn" :class="{ Qjk8aq_segBtnActive: status === 'mastered' }" @click="status = 'mastered'">Đã nắm vững <span class="Qjk8aq_segCount">{{ mistakes.length - open.length }}</span></button>
                <button type="button" class="Qjk8aq_segBtn" :class="{ Qjk8aq_segBtnActive: status === 'all' }" @click="status = 'all'">Tất cả <span class="Qjk8aq_segCount">{{ mistakes.length }}</span></button>
              </div>
              <div class="Qjk8aq_filterRow">
                <select v-model="part" aria-label="Lọc theo Part" class="Qjk8aq_filterSelect">
                  <option :value="null">Mọi Part</option>
                  <option v-for="(n, p) in partCounts" :key="p" :value="Number(p)">Part {{ p }} · {{ partInfo(Number(p)).name }} ({{ n }})</option>
                </select>
                <select v-model="category" aria-label="Lọc theo chủ điểm" class="Qjk8aq_filterSelect">
                  <option value="all">Mọi chủ điểm</option>
                  <option v-for="c in causes" :key="c.key" :value="c.key">{{ c.label }}</option>
                </select>
              </div>
              <div class="Qjk8aq_resultBar">
                <span class="Qjk8aq_resultCount">{{ filtered.length }} câu</span>
              </div>
            </div>

            <div class="Qjk8aq_questionList">
              <p v-if="!filtered.length" class="Qjk8aq_mutedNote">Không có câu nào khớp bộ lọc.</p>
              <article v-for="q in shown" :key="q.id" class="Qjk8aq_qCard" :class="{ Qjk8aq_qCardMastered: mastered.includes(q.id) }">
                <header class="Qjk8aq_qHead">
                  <div class="Qjk8aq_qHeadLeft">
                    <span class="Qjk8aq_partBadge">P{{ q.part }}</span>
                    <div>
                      <div class="Qjk8aq_qTitle">{{ qTitle(q) }}<span class="Qjk8aq_qPartName">{{ partInfo(q.part).name }}</span></div>
                      <div class="Qjk8aq_qSource">{{ q.test }}</div>
                    </div>
                  </div>
                  <div class="Qjk8aq_qStatus">
                    <span v-if="q.review.mastered" class="Qjk8aq_masteredChip">Đã nắm vững</span>
                    <span v-else-if="!q.review.wrong_count" class="Qjk8aq_wrongChip">Đã đánh dấu · Hộp {{ q.review.box }}/5</span>
                    <span v-else class="Qjk8aq_wrongChip">Sai {{ q.review.wrong_count }} lần · Hộp {{ q.review.box }}/5</span>
                  </div>
                </header>
                <p class="Qjk8aq_qSource">
                  <template v-if="!q.review.wrong_count">Bạn tự đánh dấu để ôn lại</template>
                  <template v-else>Làm sai {{ timeAgo(q.answered_at) }}</template><template v-if="q.selected"> · lần đó bạn chọn ({{ q.selected }})</template> · <b>{{ nextLabel(q) }}</b>
                </p>
                <div v-if="q.category" class="Qjk8aq_tagsRow"><span class="Qjk8aq_subCategoryBadge">{{ catLabel(q.category) }}</span></div>

                <GroupBlock v-if="groupFor(q)" :group="groupFor(q)!" />
                <img v-if="q.image_url" :src="q.image_url" alt="" style="max-height: 18rem; border-radius: 12px" />
                <audio v-if="q.audio_url" :src="q.audio_url" controls style="width: 100%" />
                <p v-if="q.stem" class="Qjk8aq_qText"><span>{{ q.stem }}</span></p>

                <ul class="Qjk8aq_choiceList">
                  <li v-for="c in q.choices" :key="c.label" class="Qjk8aq_choice" :class="choiceClass(q, c.label)" :style="{ cursor: retry[q.id] ? 'default' : 'pointer' }" @click="pick(q, c.label)">
                    <span class="Qjk8aq_choiceKey">{{ c.label }}</span><span>{{ c.text }}</span>
                  </li>
                </ul>

                <p v-if="!retry[q.id]" class="Qjk8aq_mutedNote">Chọn lại đáp án để xem lời giải.</p>
                <template v-else>
                  <button type="button" class="Qjk8aq_toggleDetailsBtn" :aria-expanded="!!details[q.id]" @click="details[q.id] = !details[q.id]">
                    <TmIcon :d="details[q.id] ? I.chevronDown : I.chevronRight" :size="16" /><span>{{ details[q.id] ? 'Ẩn giải thích' : 'Xem giải thích' }}</span>
                  </button>
                  <div v-if="details[q.id]" class="Qjk8aq_explanation">
                    <p>
                      <b :style="{ color: retry[q.id] === q.answer ? 'var(--success-text)' : 'var(--danger-text, #be123c)' }">{{ retry[q.id] === q.answer ? 'Lần này đúng rồi!' : 'Vẫn chưa đúng.' }}</b>
                      Đáp án đúng: <b>({{ q.answer }})</b>
                    </p>
                    <p v-if="q.translation"><b>Dịch nghĩa:</b> {{ q.translation }}</p>
                    <p v-if="q.transcript" style="white-space: pre-line"><b>Lời thoại:</b> {{ q.transcript }}</p>
                    <p v-if="q.explanation" style="white-space: pre-line"><b>Phân tích:</b> {{ q.explanation }}</p>
                    <p v-if="q.tip"><b>Mẹo giải nhanh:</b> {{ q.tip }}</p>
                    <p v-if="q.vocabulary"><b>Từ vựng ăn điểm:</b> {{ q.vocabulary }}</p>
                  </div>
                </template>

                <footer class="Qjk8aq_qFooter">
                  <label class="Qjk8aq_causePicker">
                    <span class="Qjk8aq_causePickerLabel">Chủ điểm</span>
                    <span class="Qjk8aq_causeSwatch" :style="{ background: colorOf(q) }" />
                    <span class="Qjk8aq_causePickerLabel">{{ q.category ? catLabel(q.category) : 'Khác' }}</span>
                  </label>
                  <div class="Qjk8aq_qActions">
                    <button type="button" class="Qjk8aq_successBtn" @click="toggleMastered(q.id)">
                      <TmIcon :d="mastered.includes(q.id) ? I.undo : I.checkCircle" :size="16" /><span>{{ mastered.includes(q.id) ? 'Đưa lại vào sổ' : 'Đã nắm vững' }}</span>
                    </button>
                    <button v-if="retry[q.id]" type="button" class="Qjk8aq_primaryBtnSm" @click="delete retry[q.id]; details[q.id] = false">
                      <TmIcon :d="I.rotate" :size="16" /><span>Làm lại</span>
                    </button>
                  </div>
                </footer>
              </article>
              <button v-if="filtered.length > limit" type="button" class="Qjk8aq_secondaryBtn" style="align-self: center" @click="limit += 10">Xem thêm câu</button>
            </div>
          </div>
        </section>

        <!-- ===== Tab từ vựng ===== -->
        <section v-else class="Qjk8aq_listSection">
          <div v-if="!words.length" class="Qjk8aq_emptyState">
            <span class="Qjk8aq_emptyIcon"><TmIcon :d="I.checkCircle" :size="32" /></span>
            <h2>Chưa có từ nào cần ôn</h2>
            <p>Từ nào bạn trả lời sai khi học sẽ tự vào đây để ôn lại.</p>
            <RouterLink class="Qjk8aq_primaryBtnSm" to="/hoc/flashcard"><span>Học từ vựng mới</span></RouterLink>
          </div>
          <template v-else>
            <div class="Qjk8aq_toolbar">
              <div class="Qjk8aq_searchWrap">
                <span class="Qjk8aq_searchIcon"><TmIcon :d="I.search" :size="16" /></span>
                <input v-model="search" placeholder="Tìm từ hoặc nghĩa..." aria-label="Tìm từ vựng" class="Qjk8aq_searchInput" type="search" />
              </div>
              <div class="Qjk8aq_segmented" role="group">
                <button type="button" class="Qjk8aq_segBtn Qjk8aq_segBtnActive">Đang học <span class="Qjk8aq_segCount">{{ words.length }}</span></button>
              </div>
              <button type="button" class="Qjk8aq_coverToggle" :class="{ Qjk8aq_coverToggleOn: cover }" :aria-pressed="cover" @click="cover = !cover; revealed = {}">
                <TmIcon :d="I.eye" :size="16" /><span>Che nghĩa để tự kiểm tra</span>
              </button>
            </div>
            <div class="Qjk8aq_wordGrid">
              <article v-for="w in shownWords" :key="w.id" class="Qjk8aq_wordCard">
                <div class="Qjk8aq_wordTop">
                  <span class="Qjk8aq_boxDots" title="Đang học">
                    <span v-for="i in 5" :key="i" class="Qjk8aq_boxDot" :class="{ Qjk8aq_boxDotOn: i <= 2 }" data-level="2" />
                  </span>
                  <span class="Qjk8aq_restChip">Band {{ w.band ?? '–' }}</span>
                </div>
                <div class="Qjk8aq_wordHead">
                  <h3 class="Qjk8aq_wordTitle">{{ w.word }}</h3>
                  <button type="button" class="Qjk8aq_pronounceBtn" :aria-label="`Nghe phát âm ${w.word}`" @click="speak(w.word)"><TmIcon :d="I.volume" :size="16" /></button>
                </div>
                <p class="Qjk8aq_wordMetaLine"><span v-if="w.ipa" class="Qjk8aq_wordIpa">{{ w.ipa }}</span><span v-if="w.pos" class="Qjk8aq_wordType">{{ w.pos }}</span></p>
                <button v-if="cover && !revealed[w.id]" type="button" class="Qjk8aq_meaningCover" @click="revealed[w.id] = true">Nhớ lại nghĩa rồi chạm để xem</button>
                <p v-else class="Qjk8aq_wordMeaning">{{ w.meaning }}</p>
                <p v-if="w.topic" class="Qjk8aq_wrongLine">Chủ đề: {{ w.topic.name }}</p>
                <template v-if="w.example">
                  <button type="button" class="Qjk8aq_toggleDetailsBtn" :aria-expanded="!!wordOpen[w.id]" @click="wordOpen[w.id] = !wordOpen[w.id]">
                    <TmIcon :d="wordOpen[w.id] ? I.chevronDown : I.chevronRight" :size="16" /><span>Ví dụ</span>
                  </button>
                  <p v-if="wordOpen[w.id]" class="Qjk8aq_exampleBox">{{ w.example }}</p>
                </template>
                <div class="Qjk8aq_cardFooter">
                  <button type="button" class="Qjk8aq_successBtn" title="Bỏ từ này khỏi sổ tay" @click="markKnown(w)"><TmIcon :d="I.checkCircle" :size="16" /><span>Đã thuộc</span></button>
                </div>
              </article>
            </div>
          </template>
        </section>
      </div>
    </template>
  </div>
</template>
