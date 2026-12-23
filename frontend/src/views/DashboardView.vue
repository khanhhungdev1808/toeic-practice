<script setup lang="ts">
/**
 * Trang Tiến độ. Markup theo trang thống kê gốc (mjCUuq_*, fy7ncG_* lịch học, CwmjMq_* chủ điểm yếu).
 * Dữ liệu: /me/stats (tổng hợp) và /attempts (lịch sử thi).
 */
import { quickSearchOpen } from '@/composables/useQuickSearch'
import { sectionLabel } from '@/lib/testSources'
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api/client'
import type { Attempt, Stats, WritingSubmission } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import ActualScoreCard from '@/components/stats/ActualScoreCard.vue'
import TourButton from '@/components/tour/TourButton.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useAsync } from '@/composables/useAsync'
import { catHint, catLabel } from '@/lib/categories'
import { todayKey } from '@/lib/daily'
import { PARTS } from '@/lib/places'
import { passMark } from '@/lib/practice'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const stats = ref<Stats | null>(null)
const history = ref<Attempt[]>([])
const writings = ref<WritingSubmission[]>([])
const tab = ref<'stats' | 'history'>(useRoute().query.tab === 'history' ? 'history' : 'stats')
const showDetail = ref(false)

const { loading, error, run } = useAsync(async () => {
  const [s, h, w] = await Promise.all([api.get('/me/stats'), api.get('/attempts'), api.get('/writing/submissions')])
  writings.value = w.data.data
  stats.value = s.data
  history.value = h.data.data
})
onMounted(run)

/**
 * Điểm dự đoán do backend tính theo quy tắc của trang gốc (PredictionService):
 * đề full gần nhất có làm từ 80% số câu, hoặc ước lượng từ ít nhất 50 câu đã làm (cả luyện tập).
 */
const predicted = computed(() => {
  const p = stats.value?.predicted
  if (!p) return null
  return { score: p.score, note: p.source === 'full' ? 'Theo đề full gần nhất' : `Ước lượng từ ${p.answered} câu đã làm` }
})
const target = computed(() => auth.user?.target_score ?? null)

/** Chênh lệch giữa 2 lượt thi full gần nhất (để hiện mũi tên lên/xuống) */
const delta = computed(() => {
  const full = history.value.filter((a) => a.total_score !== null && (a.section ?? 'full') === 'full')
  if (full.length < 2) return null
  return (full[0].total_score ?? 0) - (full[1].total_score ?? 0)
})

/* ---------- Lịch học 12 tuần (cột = tuần, bắt đầu thứ Hai) ---------- */
const heat = computed(() => {
  const active = new Set(stats.value?.activity_days ?? [])
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  const monday = new Date(today)
  monday.setDate(today.getDate() - ((today.getDay() + 6) % 7) - 7 * 11)
  const cols: { month: string; cells: { key: string; active: boolean; today: boolean; future: boolean }[] }[] = []
  let lastMonth = -1
  for (let w = 0; w < 12; w++) {
    const cells = []
    let month = ''
    for (let d = 0; d < 7; d++) {
      const day = new Date(monday)
      day.setDate(monday.getDate() + w * 7 + d)
      if (d === 0 && day.getMonth() !== lastMonth) { month = `Thg ${day.getMonth() + 1}`; lastMonth = day.getMonth() }
      const key = todayKey(day)
      cells.push({ key, active: active.has(key), today: key === todayKey(today), future: day > today })
    }
    cols.push({ month, cells })
  }
  return cols
})
const activeDays12w = computed(() => heat.value.flatMap((c) => c.cells).filter((c) => c.active).length)

/* ---------- Từ vựng ---------- */
const unlearned = computed(() => (stats.value ? Math.max(0, stats.value.words_total - stats.value.words_known - stats.value.words_learning) : 0))
const knownPct = computed(() => (stats.value?.words_total ? Math.round((100 * stats.value.words_known) / stats.value.words_total) : 0))

/* ---------- 7 Part: gộp by_category theo Part ---------- */
const parts = computed(() => PARTS.map((p) => {
  const rows = stats.value?.by_category.filter((c) => c.part === p.part) ?? []
  const total = rows.reduce((s, r) => s + r.total, 0)
  const correct = rows.reduce((s, r) => s + r.correct, 0)
  const pct = total ? Math.round((100 * correct) / total) : null
  // Mốc 75% giống vạch mục tiêu của bản gốc
  const status = pct === null ? 'empty' : pct >= 75 ? 'good' : pct >= 50 ? 'warning' : 'alert'
  return { ...p, total, pct, status }
}))
const partGroups = computed(() => [
  { label: 'Nghe (Part 1–4)', icon: I.headphones, rows: parts.value.filter((p) => p.part <= 4) },
  { label: 'Đọc (Part 5–7)', icon: I.bookOpen, rows: parts.value.filter((p) => p.part >= 5) },
])
const partAction = (p: { pct: number | null; status: string }) =>
  p.pct === null ? 'Bắt đầu luyện' : p.status === 'good' ? 'Giữ phong độ' : p.status === 'warning' ? 'Luyện thêm' : 'Cần ưu tiên'

/** Chủ điểm sai nhiều nhất (cần ít nhất 3 câu để đỡ nhiễu) */
const weakest = computed(() => (stats.value?.by_category ?? [])
  .filter((c) => c.total >= 3 && c.accuracy < passMark(c.part))
  .map((c) => ({ ...c, wrong: c.total - c.correct }))
  .sort((a, b) => b.wrong - a.wrong || a.accuracy - b.accuracy)
  .slice(0, 3))

const fmt = (d: string) => new Date(d).toLocaleString('vi-VN', { dateStyle: 'short', timeStyle: 'short' })
</script>

<template>
  <div class="sm0v6q_row" data-area="progress">
    <nav class="sm0v6q_strip" aria-label="Tiến độ">
      <button type="button" class="sm0v6q_tab" :class="{ sm0v6q_current: tab === 'stats' }" @click="tab = 'stats'"><TmIcon :d="I.target" />Thống kê</button>
      <button type="button" class="sm0v6q_tab" :class="{ sm0v6q_current: tab === 'history' }" @click="tab = 'history'"><TmIcon :d="I.calendar" />Lịch sử thi</button>
      <RouterLink to="/lo-trinh" class="sm0v6q_tab"><TmIcon :d="I.map" />Lộ trình học</RouterLink>
    </nav>
    <button type="button" class="y11HfG_button" aria-label="Tìm nhanh trang hoặc chuyên đề" @click="quickSearchOpen = true"><TmIcon :d="I.search" :size="18" /></button>
  </div>

  <LoadingState :loading="loading" :error="error">
    <div v-if="stats && tab === 'stats'" class="mjCUuq_container">
      <!-- Vé dự đoán điểm -->
      <header class="mjCUuq_ticket">
        <div class="mjCUuq_scene">
          <TourButton tour="stats" class="_8aEwW_tourButton" style="top: auto; bottom: 12px" />
          <span class="mjCUuq_stamp" aria-hidden="true">Ga Đà Lạt</span>
          <div class="mjCUuq_forecast">
            <p class="mjCUuq_route">Hành trình TOEIC</p>
            <h1 v-if="predicted" class="mjCUuq_heroScore">{{ predicted.score }}<span>điểm dự đoán</span></h1>
            <h1 v-else class="mjCUuq_heroScoreEmpty">Chưa đủ dữ liệu để dự đoán điểm</h1>
          </div>
        </div>
        <div class="mjCUuq_ticketBody">
          <template v-if="predicted">
            <p v-if="target" class="mjCUuq_gap">
              <template v-if="predicted.score >= target">Đã chạm mục tiêu <strong>{{ target }}</strong> điểm. Giữ nhịp để điểm ổn định.</template>
              <template v-else>Còn <strong>{{ target - predicted.score }} điểm</strong> nữa tới mục tiêu {{ target }}.</template>
            </p>
            <div class="mjCUuq_measured" style="gap: 28px">
              <div><h2>Điểm cao nhất</h2><strong>{{ stats.best_score ?? '—' }}</strong></div>
              <div><h2>Lượt thi</h2><strong>{{ stats.attempts }}</strong></div>
              <div><h2>Độ chính xác</h2><strong>{{ stats.accuracy ?? '—' }}%</strong></div>
              <span v-if="delta !== null" class="mjCUuq_delta" :data-direction="delta > 0 ? 'up' : delta < 0 ? 'down' : 'flat'">{{ delta > 0 ? '+' : '' }}{{ delta }} so với lần trước</span>
            </div>
            <div class="mjCUuq_ticketFoot">
              <p class="mjCUuq_heroNote">{{ predicted.note }}</p>
              <RouterLink to="/de-thi">Làm thêm đề</RouterLink>
            </div>
          </template>
          <template v-else>
            <p class="mjCUuq_firstPoint">Làm một đề full hoặc luyện ít nhất 50 câu để biết bạn còn cách mục tiêu{{ target ? ` ${target} điểm` : '' }} bao xa và nên bắt đầu từ đâu.</p>
            <RouterLink class="btn-primary" to="/de-thi">Làm đề thi thử <TmIcon :d="I.arrowRight" :size="18" /></RouterLink>
          </template>
        </div>
      </header>

      <RouterLink class="N4c9VG_first" to="/hoc/so-tay">
        <span class="N4c9VG_art" aria-hidden="true" style="background-image: url('/journey/stations/phu-yen.svg')" />
        <span class="N4c9VG_copy"><strong>Sổ tay câu sai</strong><span>Làm lại các câu từng sai, sửa lỗi trước ngày thi.</span></span>
        <TmIcon :d="I.arrowRight" :size="18" />
      </RouterLink>

      <section class="mjCUuq_kpiStrip" aria-label="Chỉ số chính">
        <RouterLink class="mjCUuq_kpi" to="/luyen-tap">
          <span class="mjCUuq_kpiIcon mjCUuq_iconPrimary"><TmIcon :d="I.checkCircle" :size="20" /></span>
          <span class="mjCUuq_kpiValue">{{ stats.questions_answered }}</span>
          <span class="mjCUuq_kpiLabel">Câu đã làm</span>
        </RouterLink>
        <RouterLink class="mjCUuq_kpi" to="/hoc/so-tay">
          <span class="mjCUuq_kpiIcon mjCUuq_iconSuccess"><TmIcon :d="I.target" :size="20" /></span>
          <span class="mjCUuq_kpiValue">{{ stats.accuracy ?? 0 }}%</span>
          <span class="mjCUuq_kpiLabel">Tỉ lệ đúng</span>
        </RouterLink>
        <RouterLink class="mjCUuq_kpi" to="/de-thi">
          <span class="mjCUuq_kpiIcon mjCUuq_iconWarning"><TmIcon :d="I.fileText" :size="20" /></span>
          <span class="mjCUuq_kpiValue">{{ stats.attempts }}</span>
          <span class="mjCUuq_kpiLabel">Lượt thi thử</span>
        </RouterLink>
      </section>

      <!-- Điểm thi thật: gấp gọn như trang gốc vì phần lớn thời gian người học chưa đi thi -->
      <details class="mjCUuq_readinessMore">
        <summary>Đã thi thật? Nhập điểm để kiểm tra dự đoán<TmIcon :d="I.chevronDown" :size="16" /></summary>
        <div class="mjCUuq_readinessMoreBody"><ActualScoreCard /></div>
      </details>

      <section class="mjCUuq_streakAndVocabGrid">
        <!-- Lịch học 12 tuần -->
        <section class="fy7ncG_card" aria-label="Lịch sử học 12 tuần gần nhất">
          <div class="fy7ncG_summary">
            <div class="fy7ncG_streakStat">
              <TmIcon :d="I.flame" :size="28" />
              <div>
                <div class="fy7ncG_streakNum"><strong>{{ stats.streak }}</strong><span>ngày liên tiếp</span></div>
                <p class="fy7ncG_streakSub">{{ activeDays12w }} ngày có học trong 12 tuần qua</p>
              </div>
            </div>
          </div>
          <div class="fy7ncG_gridWrap">
            <div class="fy7ncG_dayLabels" aria-hidden="true">
              <span class="fy7ncG_monthSpacer" />
              <span v-for="(l, i) in ['T2', '', 'T4', '', 'T6', '', 'CN']" :key="i" class="fy7ncG_dayLabel">{{ l }}</span>
            </div>
            <div class="fy7ncG_columns" role="img" :aria-label="`Đã học ${activeDays12w} ngày trong 12 tuần gần nhất`">
              <div v-for="(col, w) in heat" :key="w" class="fy7ncG_column">
                <span class="fy7ncG_monthLabel">{{ col.month }}</span>
                <span v-for="c in col.cells" :key="c.key" :title="`${c.key}: ${c.active ? 'Có học' : 'Chưa học'}`" class="fy7ncG_cell"
                  :class="{ fy7ncG_cellActive: c.active, fy7ncG_cellToday: c.today, fy7ncG_cellFuture: c.future }" />
              </div>
            </div>
          </div>
        </section>

        <!-- Từ vựng -->
        <div class="mjCUuq_card">
          <h2 class="mjCUuq_cardTitle"><TmIcon :d="I.book" :size="20" /><span>Tiến độ từ vựng</span></h2>
          <div class="mjCUuq_vocabNumbers">
            <div class="mjCUuq_vocabNumber"><span class="mjCUuq_vocabDot mjCUuq_segMastered" aria-hidden="true" /><strong>{{ stats.words_known }}</strong><span>Đã thuộc</span></div>
            <div class="mjCUuq_vocabNumber"><span class="mjCUuq_vocabDot mjCUuq_segLearning" aria-hidden="true" /><strong>{{ stats.words_learning }}</strong><span>Đang học</span></div>
            <div class="mjCUuq_vocabNumber"><span class="mjCUuq_vocabDot mjCUuq_segUnstudied" aria-hidden="true" /><strong>{{ unlearned }}</strong><span>Chưa học</span></div>
          </div>
          <div class="mjCUuq_vocabBar" :aria-label="`Đã thuộc ${knownPct}% kho từ vựng`">
            <div v-if="stats.words_known" class="mjCUuq_segMastered" :style="{ flexGrow: stats.words_known }" />
            <div v-if="stats.words_learning" class="mjCUuq_segLearning" :style="{ flexGrow: stats.words_learning }" />
            <div v-if="unlearned" class="mjCUuq_segUnstudied" :style="{ flexGrow: unlearned }" />
          </div>
          <div class="mjCUuq_vocabFoot">
            <span>Đã thuộc {{ knownPct }}% kho {{ stats.words_total }} từ</span>
            <RouterLink class="mjCUuq_partActionBtn" to="/hoc" style="white-space: nowrap"><span>Học từ mới</span><TmIcon :d="I.arrowRight" :size="16" /></RouterLink>
          </div>
        </div>
      </section>

      <!-- Độ chính xác 7 Part -->
      <section class="mjCUuq_sevenPartsSection">
        <div class="mjCUuq_sectionHeader">
          <div>
            <h2 class="mjCUuq_sectionTitle">Độ chính xác 7 Part</h2>
            <p class="mjCUuq_sectionSubtitle">Tính trên mọi câu đã làm ở Luyện tập và Đề thi. Vạch mờ là mốc 75%.</p>
          </div>
        </div>
        <div class="mjCUuq_partsColumnsGrid">
          <div v-for="g in partGroups" :key="g.label" class="mjCUuq_partGroupCard">
            <div class="mjCUuq_partGroupHeader"><TmIcon :d="g.icon" :size="18" />{{ g.label }}</div>
            <div class="mjCUuq_partsList">
              <RouterLink v-for="p in g.rows" :key="p.part" :to="`/luyen-tap/part/${p.part}`" class="mjCUuq_partRow" :data-status="p.status">
                <span class="mjCUuq_partNameWrap"><strong>P{{ p.part }}</strong><span>{{ p.name }}</span><b>{{ p.pct === null ? '—' : `${p.pct}%` }}</b></span>
                <span class="mjCUuq_partProgressBg"><span class="mjCUuq_partProgressFill" :style="{ width: `${p.pct ?? 0}%`, display: 'block' }" /><span class="mjCUuq_partGoalTick" /></span>
                <span class="mjCUuq_partActionRow"><span>{{ p.total }} câu đã làm</span><span>{{ partAction(p) }} <TmIcon :d="I.arrowRight" :size="14" /></span></span>
              </RouterLink>
            </div>
          </div>
        </div>
      </section>

      <button type="button" class="mjCUuq_detailToggleBtn" :aria-expanded="showDetail" @click="showDetail = !showDetail">
        <span>{{ showDetail ? 'Ẩn phân tích chi tiết' : 'Xem phân tích chi tiết' }}</span>
        <TmIcon :d="I.chevronDown" :size="16" :style="{ transform: showDetail ? 'rotate(180deg)' : '' }" />
      </button>

      <section v-if="showDetail" class="mjCUuq_fullWidthSection">
        <div class="CwmjMq_container">
          <div class="CwmjMq_header">
            <h2 class="CwmjMq_title">Chủ điểm hay sai nhất</h2>
            <p class="CwmjMq_subtitle">Xếp theo số câu sai, chỉ tính chủ điểm đã làm từ 3 câu trở lên.</p>
          </div>
          <div class="CwmjMq_insightsSection">
            <h3 class="CwmjMq_insightsTitle"><TmIcon :d="I.alertCircle" :size="18" /><span>Chủ điểm sai nhiều nhất ({{ weakest.length }})</span></h3>
            <p v-if="!weakest.length" class="CwmjMq_adviceText">Chưa đủ dữ liệu. Làm thêm vài bài luyện để thấy chủ điểm cần ôn.</p>
            <div v-for="(c, i) in weakest" :key="`${c.part}-${c.category}`" class="CwmjMq_weaknessCard">
              <div class="CwmjMq_weaknessHeader">
                <div style="display: flex; align-items: center; gap: 0.4rem">
                  <span class="CwmjMq_rankBadge" :class="`CwmjMq_rankBadge${i + 1}`">#{{ i + 1 }}</span>
                  <span class="CwmjMq_categoryName">{{ catLabel(c.category) }}</span>
                  <span class="CwmjMq_categorySub">(Part {{ c.part }})</span>
                </div>
                <span class="CwmjMq_mistakeBadge">Sai {{ c.wrong }}/{{ c.total }}</span>
              </div>
              <p class="CwmjMq_adviceText"><strong>Đang đúng {{ c.accuracy }}%. </strong>{{ catHint(c.category) || 'Làm lại các câu sai rồi luyện thêm một lượt cùng chủ điểm.' }}</p>
              <div class="CwmjMq_actionRow">
                <RouterLink class="CwmjMq_actionBtn" to="/hoc/so-tay"><span>Xem câu sai</span><TmIcon :d="I.arrowRight" :size="14" /></RouterLink>
                <RouterLink class="CwmjMq_actionBtn" :to="{ path: `/luyen-tap/part/${c.part}`, query: { category: c.category } }"><TmIcon :d="I.zap" :size="14" /><span>Luyện tập</span></RouterLink>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- Lịch sử thi -->
    <div v-else-if="tab === 'history'" class="mjCUuq_container">
    <section class="mjCUuq_examHistorySection">
      <div class="mjCUuq_examHistoryHeader">
        <div class="mjCUuq_examHistoryHeaderInfo">
          <h2>Lịch sử thi thử</h2>
          <p>{{ history.length }} lượt đã nộp. Bấm vào một lượt để xem lại từng câu.</p>
        </div>
      </div>
      <div class="mjCUuq_historyTableCard">
        <div v-if="history.length" class="mjCUuq_historyTableWrapper">
          <table class="mjCUuq_historyTable">
            <thead><tr><th>Ngày làm</th><th>Đề</th><th>Đúng</th><th>Nghe</th><th>Đọc</th><th>Tổng</th><th /></tr></thead>
            <tbody>
              <tr v-for="a in history" :key="a.id">
                <td>{{ fmt(a.submitted_at!) }}</td>
                <td><RouterLink class="mjCUuq_historyTestLink" :to="`/de-thi/${a.test?.slug}`">{{ a.test?.title }}{{ sectionLabel(a.section) ? ` · ${sectionLabel(a.section)}` : '' }}</RouterLink></td>
                <td data-label="Đúng">{{ a.correct_count }}/{{ a.total_questions }}</td>
                <td data-label="Nghe">{{ a.listening_score ?? '—' }}</td>
                <td data-label="Đọc">{{ a.reading_score ?? '—' }}</td>
                <td data-label="Tổng"><span class="mjCUuq_scoreBadge">{{ a.total_score ?? '—' }}</span></td>
                <td><div class="mjCUuq_tableActions"><RouterLink class="mjCUuq_tableActionBtn" :to="`/ket-qua/${a.id}`">Xem lại <TmIcon :d="I.arrowRight" :size="14" /></RouterLink></div></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="mjCUuq_emptyHistory">
          <p>Bạn chưa làm đề nào.</p>
          <RouterLink to="/de-thi" class="btn-primary">Làm đề đầu tiên</RouterLink>
        </div>
      </div>
    </section>

    <!-- Lịch sử bài viết (Luyện viết), dùng lại bảng của lịch sử thi -->
    <section class="mjCUuq_examHistorySection">
      <div class="mjCUuq_examHistoryHeader">
        <div class="mjCUuq_examHistoryHeaderInfo">
          <h2>Lịch sử bài viết</h2>
          <p>{{ writings.length }} bài đã nộp. Bấm "Viết lại" để mở đề và xem bài mẫu.</p>
        </div>
      </div>
      <div class="mjCUuq_historyTableCard">
        <div v-if="writings.length" class="mjCUuq_historyTableWrapper">
          <table class="mjCUuq_historyTable">
            <thead><tr><th>Ngày nộp</th><th>Đề</th><th>Số từ</th><th>AI chấm</th><th /></tr></thead>
            <tbody>
              <tr v-for="w in writings" :key="w.id">
                <td>{{ fmt(w.created_at) }}</td>
                <td>{{ w.task?.title }}</td>
                <td data-label="Số từ">{{ w.word_count }}</td>
                <td data-label="AI chấm">
                  <span v-if="w.ai_score !== null" class="mjCUuq_scoreBadge">{{ w.ai_score }}/{{ w.ai_max }}</span>
                  <template v-else>—</template>
                </td>
                <td><div class="mjCUuq_tableActions"><RouterLink class="mjCUuq_tableActionBtn" :to="`/luyen-tap/viet?task=${w.task?.slug}`">Viết lại <TmIcon :d="I.arrowRight" :size="14" /></RouterLink></div></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="mjCUuq_emptyHistory">
          <p>Bạn chưa nộp bài viết nào.</p>
          <RouterLink to="/luyen-tap/viet" class="btn-primary">Luyện viết</RouterLink>
        </div>
      </div>
    </section>
    </div>
  </LoadingState>
</template>
