<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Stats } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import PlanForm from '@/components/roadmap/PlanForm.vue'
import TopicMap from '@/components/roadmap/TopicMap.vue'
import TourButton from '@/components/tour/TourButton.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useAsync } from '@/composables/useAsync'
import { quickSearchOpen } from '@/composables/useQuickSearch'
import { todayKey } from '@/lib/daily'
import { catLabel } from '@/lib/categories'
import { mergeTopics } from '@/lib/topics'
import { dayMonth, feasibility, fetchPlan, resetPlan, weekdayName, type PlanDay, type PlanTask, type StudyPlan } from '@/lib/studyPlan'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

/**
 * "Lộ trình học" (markup gốc ZYEe4a_*, SNBvda_*, csGh4q_*, _4IqjYG_*). Lịch do backend xếp
 * (StudyPlanService); trang này chỉ hiển thị. Bản gốc còn gói Pro, xếp hạng và bộ dấu sưu tầm: không làm.
 */
const auth = useAuthStore()
const plan = ref<StudyPlan | null>(null)
const stats = ref<Stats | null>(null)
const cats = ref<{ part: number; category: string | null; total: number }[]>([])
const editing = ref(false)
const short = ref(false)
const week = ref(0)
const picked = ref<string | null>(null)
const openWeek = ref(-1)
const sections = ref({ score: false, topics: false, weeks: false })

const today = todayKey()

const { loading, error, run } = useAsync(async () => {
  const [p, s, c] = await Promise.all([fetchPlan(), api.get('/me/stats'), api.get('/questions/categories')])
  plan.value = p
  stats.value = s.data
  cats.value = c.data.data
  jumpToToday()
})
onMounted(run)

const days = computed(() => plan.value?.days ?? [])
const todayIndex = computed(() => Math.max(0, days.value.findIndex((d) => d.date >= today)))
/** Ngày đang xem: mặc định là hôm nay, bấm trên lịch tuần thì đổi */
const day = computed<PlanDay | undefined>(() => days.value.find((d) => d.date === picked.value) ?? days.value[todayIndex.value])
function jumpToToday() {
  picked.value = null
  week.value = Math.floor(todayIndex.value / 7)
  openWeek.value = week.value
}

const weeks = computed(() => {
  const out: PlanDay[][] = []
  days.value.forEach((d, i) => (i % 7 ? out[out.length - 1]!.push(d) : out.push([d])))
  return out
})
const dayDone = (d: PlanDay) => d.tasks.length > 0 && d.tasks.every((t) => t.done)
const allTasks = computed(() => days.value.flatMap((d) => d.tasks))
const doneTasks = computed(() => allTasks.value.filter((t) => t.done).length)

const shownTasks = computed(() => (short.value ? day.value?.tasks.slice(0, 2) : day.value?.tasks) ?? [])
const minutesLeft = computed(() => shownTasks.value.filter((t) => !t.done).reduce((s, t) => s + t.minutes, 0))
const upcoming = computed(() => days.value.find((d) => d.date > (day.value?.date ?? today) && !d.rest))

const start = computed(() => plan.value?.start_estimate)
const target = computed(() => plan.value?.settings.target_score ?? 650)
const hint = computed(() => {
  if (!plan.value || !start.value) return null
  const left = days.value.filter((d) => d.date >= today && !d.rest).length
  return feasibility(start.value.score, target.value, left, plan.value.settings.daily_minutes)
})

// Thang trình độ 10–990, giống bản gốc
const BANDS = [
  { name: 'Mất gốc', range: '10–300', size: 290, max: 300 },
  { name: 'Nền tảng', range: '300–500', size: 200, max: 500 },
  { name: 'Trung cấp', range: '500–700', size: 200, max: 700 },
  { name: 'Nâng cao', range: '700–850', size: 150, max: 850 },
  { name: 'Chuyên sâu', range: '850–990', size: 140, max: 990 },
]
const pos = (score: number) => ((Math.max(10, Math.min(990, score)) - 10) / 980) * 100
const band = computed(() => BANDS.find((b) => (start.value?.score ?? 450) < b.max) ?? BANDS[BANDS.length - 1]!)

const topics = computed(() => mergeTopics(cats.value, stats.value))
const passed = computed(() => topics.value.filter((t) => t.status === 'passed').length)
const weak = computed(() => topics.value.filter((t) => t.status === 'weak').length)

/** Backend giữ tên dạng câu gốc (để lọc câu); hiển thị thì dùng nhãn tiếng Việt như các trang khác */
const titleOf = (t: PlanTask) => (t.category ? `Luyện Part ${t.part}: ${catLabel(t.category)}` : t.title)

async function reset() {
  if (!window.confirm('Làm lại lộ trình từ đầu? Ngày 1 sẽ tính là hôm nay.')) return
  plan.value = await resetPlan()
  jumpToToday()
}
function saved(p: StudyPlan) {
  plan.value = p
  editing.value = false
  jumpToToday()
  // mục tiêu / số phút / ngày thi nằm trên tài khoản: cập nhật để các trang khác thấy ngay
  if (auth.user) Object.assign(auth.user, { target_score: p.settings.target_score, daily_minutes: p.settings.daily_minutes, exam_date: p.settings.exam_date })
}
</script>

<template>
  <div class="sm0v6q_row" data-area="progress">
    <nav class="sm0v6q_strip" aria-label="Tiến độ">
      <RouterLink to="/tien-do" class="sm0v6q_tab"><TmIcon :d="I.target" />Thống kê</RouterLink>
      <RouterLink :to="{ path: '/tien-do', query: { tab: 'history' } }" class="sm0v6q_tab"><TmIcon :d="I.calendar" />Lịch sử thi</RouterLink>
      <span class="sm0v6q_tab sm0v6q_current" aria-current="page"><TmIcon :d="I.map" />Lộ trình học</span>
    </nav>
    <button type="button" class="y11HfG_button" aria-label="Tìm nhanh trang hoặc chuyên đề" @click="quickSearchOpen = true"><TmIcon :d="I.search" :size="18" /></button>
  </div>

  <LoadingState :loading="loading" :error="error">
    <div v-if="plan && day && start" class="ZYEe4a_container">
      <PlanForm v-if="editing" :settings="plan.settings" :estimate="start.score" @saved="saved" @cancel="editing = false" />
      <template v-else>
        <header class="ZYEe4a_planHeader">
          <div class="ZYEe4a_postcard">
            <div class="ZYEe4a_scenery" style="background-image: url('/journey/hoi-an.svg')" />
            <div class="ZYEe4a_summitCopy">
              <div class="ZYEe4a_eyebrow"><TmIcon :d="I.compass" :size="16" /> Ngày {{ day.n }}/{{ days.length }}</div>
              <h1 class="ZYEe4a_planTitle">Lộ trình <span>{{ target }}+</span></h1>
              <div class="ZYEe4a_budget"><span>{{ plan.settings.daily_minutes }} phút/ngày</span></div>
            </div>
            <div class="ZYEe4a_place"><strong>Hội An</strong><span>Đèn lồng bên sông Hoài</span></div>
            <button type="button" class="ZYEe4a_editPlanBtn" @click="editing = true"><TmIcon :d="I.sliders" :size="18" /><span>Chỉnh sửa</span></button>
          </div>
          <div class="ZYEe4a_ticketFoot">
            <p class="ZYEe4a_planSubtitle">
              Điểm xuất phát:
              <strong>{{ start.source === 'guess' ? 'chưa có' : start.score }}</strong>
              <span class="ZYEe4a_hideOnPhone">{{ start.source === 'guess' ? ' (tạm đoán ~450)' : start.source === 'predicted' ? ' (điểm dự đoán)' : ' (bạn nhập)' }}</span>
              · <button type="button" class="ZYEe4a_inlineLinkBtn" @click="editing = true">Nhập điểm</button>
            </p>
            <TourButton tour="roadmap" class="s2VTia_launch" />
            <div class="ZYEe4a_routeCount">
              <progress class="ZYEe4a_routeProgress" :value="doneTasks" :max="allTasks.length || 1" />
              <span>{{ doneTasks }}/{{ allTasks.length }} nhiệm vụ</span>
            </div>
          </div>
        </header>

        <div class="ZYEe4a_board">
          <section class="ZYEe4a_todayCard">
            <div class="ZYEe4a_todayHeader">
              <div>
                <h2 class="ZYEe4a_todayTitle">{{ day.date === today ? 'Nhiệm vụ hôm nay' : `Nhiệm vụ ngày ${day.n}` }}</h2>
                <p class="ZYEe4a_hereLine">{{ weekdayName(day.date) }}, {{ dayMonth(day.date) }} · <strong>{{ day.rest ? 'Ngày nghỉ' : minutesLeft ? `Còn ${minutesLeft} phút` : 'Đã xong' }}</strong></p>
              </div>
              <button v-if="day.tasks.length > 2" type="button" class="ZYEe4a_syncBtn" :aria-pressed="short" @click="short = !short">
                <TmIcon :d="I.clock" :size="16" /><span>{{ short ? 'Xem đủ nhiệm vụ' : 'Rút gọn' }}</span>
              </button>
            </div>

            <section v-if="plan.review_due" class="N4c9VG_ticket">
              <div class="N4c9VG_top">
                <RouterLink class="N4c9VG_album" to="/hoc/so-tay"><TmIcon :d="I.mapPin" :size="16" /> Câu sai đến hẹn <b>{{ plan.review_due }}</b></RouterLink>
              </div>
              <RouterLink class="N4c9VG_stop" to="/hoc/so-tay">
                <span class="N4c9VG_art" style="background-image: url('/journey/stations/phu-yen.svg')" />
                <span class="N4c9VG_copy"><span class="N4c9VG_meta">Ôn theo hộp Leitner</span><strong>Sổ tay câu sai</strong><span>Làm lại trước khi đọc lời giải</span></span>
                <span class="N4c9VG_action">Ôn ngay <TmIcon :d="I.arrowRight" :size="14" /></span>
              </RouterLink>
            </section>

            <div class="ZYEe4a_tasksList">
              <details v-for="(t, i) in shownTasks" :key="`${day.date}-${t.key}`" class="ZYEe4a_taskItem" :data-done="t.done" :open="!t.done && shownTasks.findIndex((x) => !x.done) === i">
                <summary class="ZYEe4a_taskRow">
                  <span class="ZYEe4a_checkboxBtn"><TmIcon v-if="t.done" :d="I.check" :size="16" /><template v-else>{{ i + 1 }}</template></span>
                  <span class="ZYEe4a_taskTitle"><span v-if="t.done" class="ZYEe4a_doneLabel">Đã xong · </span>{{ titleOf(t) }}</span>
                  <span class="ZYEe4a_timeTag">{{ t.minutes }} phút</span>
                  <TmIcon :d="I.chevronDown" :size="16" />
                </summary>
                <div class="ZYEe4a_taskContent">
                  <p class="ZYEe4a_taskDesc">{{ t.desc }}</p>
                  <div class="ZYEe4a_taskRight">
                    <RouterLink v-if="day.date <= today" class="ZYEe4a_actionBtn" :class="{ ZYEe4a_actionBtnQuiet: t.done }" :to="t.link">{{ t.done ? 'Làm lại' : 'Học ngay' }} <TmIcon :d="I.arrowRight" :size="14" /></RouterLink>
                  </div>
                </div>
              </details>
              <p v-if="day.rest" class="ZYEe4a_planHint">Hôm nay là ngày nghỉ theo nhịp học bạn chọn.</p>
            </div>
            <p class="ZYEe4a_phase"><TmIcon :d="I.flag" :size="14" /> {{ plan.phases[day.phase] }} · {{ day.tasks.filter((t) => t.done).length }}/{{ day.tasks.length }} bước đã xong</p>
          </section>

          <div class="ZYEe4a_aside">
            <section class="SNBvda_journey">
              <div class="SNBvda_controls">
                <h2>Tuần {{ week + 1 }} <span>/ {{ weeks.length }}</span></h2>
                <button type="button" aria-label="Tuần trước" :disabled="week === 0" @click="week--"><TmIcon :d="I.chevronLeft" :size="18" /></button>
                <button type="button" aria-label="Tuần sau" :disabled="week >= weeks.length - 1" @click="week++"><TmIcon :d="I.chevronRight" :size="18" /></button>
              </div>
              <div class="SNBvda_route">
                <button v-for="d in weeks[week]" :key="d.date" type="button" class="SNBvda_day" :data-done="dayDone(d)" :aria-current="d.date === today ? 'date' : undefined" :aria-pressed="d.date === day.date" :aria-label="`Ngày ${d.n}`" @click="picked = d.date">
                  <span><TmIcon v-if="d.tasks.some((t) => t.type === 'exam')" :d="I.flag" :size="14" /><template v-else>{{ d.rest ? '–' : d.n }}</template></span>
                  <small>{{ dayMonth(d.date) }}</small>
                </button>
              </div>
              <div class="SNBvda_legend">
                <span>{{ weeks[week]?.filter(dayDone).length ?? 0 }}/{{ weeks[week]?.filter((d) => !d.rest).length ?? 0 }} buổi đã xong</span>
                <span><TmIcon :d="I.flag" :size="14" />Bài kiểm tra</span>
              </div>
            </section>

            <section v-if="upcoming" class="ZYEe4a_upcoming">
              <div class="ZYEe4a_nextTop">
                <div class="ZYEe4a_miniature" style="background-image: url('/journey/mui-dien.svg')" />
                <div>
                  <div class="ZYEe4a_eyebrow">Buổi kế tiếp</div>
                  <h3>Hẹn ở Mũi Điện</h3>
                  <span>{{ weekdayName(upcoming.date) }}, {{ dayMonth(upcoming.date) }} · {{ upcoming.tasks.reduce((s, t) => s + t.minutes, 0) }} phút</span>
                </div>
              </div>
              <p v-if="upcoming.tasks[0]">{{ titleOf(upcoming.tasks[0]) }}</p>
              <button type="button" class="ZYEe4a_previewNextDayBtn" @click="picked = upcoming.date; week = Math.floor((upcoming.n - 1) / 7)">Xem trước Ngày {{ upcoming.n }} <TmIcon :d="I.arrowRight" :size="14" /></button>
            </section>
          </div>
        </div>

        <p v-if="hint" class="ZYEe4a_planHint">{{ hint.text }} <button type="button" class="ZYEe4a_inlineLinkBtn" @click="editing = true">Chỉnh lộ trình</button></p>

        <details class="ZYEe4a_topicMap" :open="sections.score" @toggle="sections.score = ($event.target as HTMLDetailsElement).open">
          <summary class="ZYEe4a_topicMapHeader"><h2 class="ZYEe4a_timelineTitle"><TmIcon :d="I.target" :size="18" /> Điểm số và tiến độ</h2><TmIcon :d="I.chevronDown" :size="18" /></summary>
          <section class="csGh4q_ladder">
            <div class="csGh4q_summary"><span>Bạn đang ở <strong>{{ band.name }}</strong> · còn <strong>{{ Math.max(0, target - start.score) }}</strong> điểm tới mục tiêu {{ target }}</span></div>
            <div class="csGh4q_track">
              <div v-for="b in BANDS" :key="b.name" class="csGh4q_band" :style="{ flexGrow: b.size }" />
              <div v-if="target > start.score" class="csGh4q_stretch" :style="{ left: `${pos(start.score)}%`, width: `${pos(target) - pos(start.score)}%` }" />
              <div class="csGh4q_marker" :class="{ csGh4q_markerGuess: start.source === 'guess' }" :style="{ left: `${pos(start.score)}%` }"><span class="csGh4q_markerLabel">{{ start.source === 'guess' ? '~' : '' }}{{ start.score }}</span></div>
              <div class="csGh4q_goal" :style="{ left: `${pos(target)}%` }"><TmIcon :d="I.flag" :size="12" /></div>
            </div>
            <ol class="csGh4q_names">
              <li v-for="b in BANDS" :key="b.name" :style="{ flexGrow: b.size }"><span class="csGh4q_bandName">{{ b.name }}</span><span class="csGh4q_bandRange">{{ b.range }}</span></li>
            </ol>
          </section>
          <section class="_4IqjYG_card">
            <div class="_4IqjYG_kpiGrid">
              <div class="_4IqjYG_kpiItem"><span class="_4IqjYG_kpiLabel">Điểm dự đoán</span><strong class="_4IqjYG_kpiValue">{{ stats?.predicted?.score ?? 'Chưa đo' }}</strong><span class="_4IqjYG_kpiMeta">{{ stats?.predicted ? 'Theo bài đã làm' : 'Làm 50 câu hoặc 1 đề full' }}</span></div>
              <div class="_4IqjYG_kpiItem"><span class="_4IqjYG_kpiLabel">Chủ đề vững</span><strong class="_4IqjYG_kpiValue">{{ passed }}/{{ topics.length }}</strong><span class="_4IqjYG_kpiMeta">{{ weak }} dạng cần củng cố</span></div>
              <div class="_4IqjYG_kpiItem"><span class="_4IqjYG_kpiLabel">Chuỗi ngày học</span><strong class="_4IqjYG_kpiValue">{{ stats?.streak ?? 0 }} ngày</strong><span class="_4IqjYG_kpiMeta">Học liên tiếp</span></div>
              <div class="_4IqjYG_kpiItem"><span class="_4IqjYG_kpiLabel">Chặng tuần</span><strong class="_4IqjYG_kpiValue">{{ weeks.filter((w) => w.every((d) => d.rest || dayDone(d))).length }} tuần xong</strong><span class="_4IqjYG_kpiMeta">Trên {{ weeks.length }} tuần</span></div>
            </div>
          </section>
        </details>

        <details class="ZYEe4a_topicMap" :open="sections.topics" @toggle="sections.topics = ($event.target as HTMLDetailsElement).open">
          <summary class="ZYEe4a_topicMapHeader"><h2 class="ZYEe4a_timelineTitle"><TmIcon :d="I.book" :size="18" /> Bản đồ chủ đề <small class="ZYEe4a_topicMapCount">{{ topics.length }} chủ đề · {{ weak }} cần củng cố</small></h2><TmIcon :d="I.chevronDown" :size="18" /></summary>
          <TopicMap :cats="cats" :stats="stats" />
        </details>

        <details class="ZYEe4a_topicMap" data-tour="weeks" :open="sections.weeks" @toggle="sections.weeks = ($event.target as HTMLDetailsElement).open">
          <summary class="ZYEe4a_topicMapHeader"><h2 class="ZYEe4a_timelineTitle"><TmIcon :d="I.map" :size="18" /> Lịch học từng tuần</h2><TmIcon :d="I.chevronDown" :size="18" /></summary>
          <div class="ZYEe4a_roadmapToolbar">
            <button type="button" class="ZYEe4a_syncBtn" @click="jumpToToday">Về hôm nay</button>
            <button type="button" class="ZYEe4a_syncBtn" @click="reset"><TmIcon :d="I.rotate" :size="14" /> Thiết lập lại từ đầu</button>
          </div>
          <div v-for="(w, wi) in weeks" :key="wi" class="ZYEe4a_weekCluster">
            <div class="ZYEe4a_weekHeader" role="button" tabindex="0" :aria-expanded="openWeek === wi" @click="openWeek = openWeek === wi ? -1 : wi" @keydown.enter="openWeek = openWeek === wi ? -1 : wi">
              <div class="ZYEe4a_weekHeaderLeft">
                <span class="ZYEe4a_weekTitle">Tuần {{ wi + 1 }} (Ngày {{ w[0]!.n }} - {{ w[w.length - 1]!.n }})</span>
                <span class="ZYEe4a_weekPhaseTag">• Giai đoạn {{ w[0]!.phase }}</span>
                <span v-if="w.some((d) => d.tasks.some((t) => t.type === 'exam'))" class="ZYEe4a_weekFocusTag">Có bài thi thử</span>
              </div>
              <div class="ZYEe4a_weekHeaderRight">
                <span class="ZYEe4a_weekStrip"><i v-for="d in w" :key="d.date" :data-state="dayDone(d) ? 'done' : d.date === today ? 'now' : undefined" /></span>
                <span class="ZYEe4a_weekProgressPill">{{ w.filter(dayDone).length }}/{{ w.filter((d) => !d.rest).length }} Ngày xong</span>
                <TmIcon :d="I.chevronDown" :size="16" />
              </div>
            </div>
            <template v-if="openWeek === wi">
              <div v-for="d in w" :key="d.date" class="ZYEe4a_roadmapDayCard" :class="{ ZYEe4a_currentDayCard: d.date === today, ZYEe4a_completedDayCard: dayDone(d) }">
                <div class="ZYEe4a_roadmapDayHeader">
                  <div class="ZYEe4a_roadmapDayTitle"><span>Ngày {{ d.n }}</span> <span style="font-size: 0.8rem; color: var(--text-secondary); font-weight: 500">• {{ weekdayName(d.date) }}, {{ dayMonth(d.date) }}</span></div>
                  <span class="ZYEe4a_roadmapDayStatus">{{ d.rest ? 'Nghỉ' : `${d.tasks.filter((t) => t.done).length}/${d.tasks.length} xong` }}</span>
                </div>
                <div class="ZYEe4a_roadmapTaskList">
                  <div v-for="t in d.tasks" :key="t.key" class="ZYEe4a_roadmapTaskItem">
                    <div class="ZYEe4a_roadmapTaskLeft">
                      <span class="ZYEe4a_checkboxBtn"><TmIcon v-if="t.done" :d="I.check" :size="14" /></span>
                      <span class="ZYEe4a_roadmapTaskTitle">{{ titleOf(t) }}</span>
                    </div>
                    <div class="ZYEe4a_roadmapTaskRight">
                      <span style="font-size: 0.78rem; color: var(--text-secondary); font-weight: 600">{{ t.minutes }}p</span>
                      <RouterLink v-if="d.date <= today" class="ZYEe4a_roadmapActionBtn" :to="t.link">{{ t.done ? 'Làm lại' : 'Học ngay' }}</RouterLink>
                    </div>
                  </div>
                </div>
              </div>
            </template>
          </div>
        </details>
      </template>
    </div>
  </LoadingState>
</template>
