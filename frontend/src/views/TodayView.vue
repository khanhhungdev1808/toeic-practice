<script setup lang="ts">
import TourButton from '@/components/tour/TourButton.vue'
import { useRouter } from 'vue-router'
import { quickSearchOpen } from '@/composables/useQuickSearch'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Stats } from '@/api/types'
import { currentWeek, daysUntil, greeting, isDone, todayKey, weekdayShort } from '@/lib/daily'
import { PARTS, partInfo } from '@/lib/places'
import { useAuthStore } from '@/stores/auth'

/**
 * Trang "Hôm nay": gợi ý 3 bước học trong ngày dựa trên dữ liệu thật
 * (số từ đã ôn hôm nay, dạng câu yếu nhất, đề đã làm hôm nay).
 * Markup và class (_8aEwW_*, WhYrzq_*...) chép từ trang Hôm nay gốc, CSS ở src/styles/tm.css.
 */
const router = useRouter()
const auth = useAuthStore()
const stats = ref<Stats | null>(null)
const loaded = ref(false)

onMounted(async () => {
  if (auth.isLoggedIn) {
    try { stats.value = (await api.get('/me/stats')).data } catch { /* bỏ qua: vẫn hiện lộ trình mặc định */ }
  }
  loaded.value = true
})

const WORD_GOAL = 10
const minutes = computed(() => auth.user?.daily_minutes ?? 30)

/** Part cần luyện: Part có dạng câu tỉ lệ đúng thấp nhất (đã làm ít nhất 3 câu), mặc định Part 5 */
const focusPart = computed(() => {
  const weak = stats.value?.by_category.find((c) => c.total >= 3)
  return partInfo(weak?.part ?? 5)
})

const steps = computed(() => {
  const s = stats.value
  const wordsToday = s?.today.words_reviewed ?? 0
  return [
    {
      key: 'vocab', eyebrow: 'Từ vựng', title: `Học ${WORD_GOAL} từ mới & ôn từ sắp quên`, minutes: 10,
      sub: wordsToday ? `Đã ôn ${wordsToday}/${WORD_GOAL} từ hôm nay` : 'Thử nhớ nghĩa trước khi lật thẻ.',
      to: '/hoc/flashcard', done: wordsToday >= WORD_GOAL,
    },
    {
      key: 'practice', eyebrow: `Part ${focusPart.value.part}`, title: `Luyện Part ${focusPart.value.part}: ${focusPart.value.name}`, minutes: 10,
      sub: s?.by_category.length ? 'Chọn theo dạng câu bạn đang làm sai nhiều nhất.' : focusPart.value.desc,
      to: `/luyen-tap/part/${focusPart.value.part}`, done: isDone('practice'),
    },
    minutes.value >= 60
      ? { key: 'test', eyebrow: 'Đề thi', title: 'Làm 1 đề thi thử có tính giờ', minutes: 120, sub: 'Chấm điểm và xem lời giải ngay sau khi nộp.', to: '/de-thi', done: (s?.today.attempts ?? 0) > 0 }
      : { key: 'notebook', eyebrow: 'Sổ tay', title: 'Ôn lại câu từng làm sai', minutes: 5, sub: 'Làm lại trước khi đọc lời giải.', to: '/hoc/so-tay', done: isDone('notebook') },
  ]
})
const doneCount = computed(() => steps.value.filter((s) => s.done).length)
const current = computed(() => steps.value.find((s) => !s.done))
const currentIndex = computed(() => (current.value ? steps.value.indexOf(current.value) : -1))

/** Phím tắt ghi cạnh nút "Học ngay": bấm số của bước đang làm để vào luôn */
function onShortcut(e: KeyboardEvent) {
  if (!current.value || quickSearchOpen.value || e.repeat || e.ctrlKey || e.metaKey || e.altKey) return
  // Đang gõ trong ô nhập thì số là chữ, không phải phím tắt
  if ((e.target as HTMLElement).closest('input, textarea, select, [contenteditable]')) return
  if (e.key === String(currentIndex.value + 1)) router.push(current.value.to)
}
onMounted(() => window.addEventListener('keydown', onShortcut))
onUnmounted(() => window.removeEventListener('keydown', onShortcut))

// Nhịp học tuần này
const week = computed(() => currentWeek().map((d) => ({
  label: weekdayShort(d), key: todayKey(d),
  active: stats.value?.activity_days.includes(todayKey(d)) ?? false,
  today: todayKey(d) === todayKey(), future: d > new Date(),
})))

/** Trạm hôm nay: mỗi ngày trong tuần ứng với một Part (7 Part = 7 ngày) */
const stationToday = computed(() => PARTS[(new Date().getDay() + 6) % 7]!)

const examDays = computed(() => (auth.user?.exam_date ? daysUntil(auth.user.exam_date) : null))
const dateShort = computed(() => {
  const d = new Date()
  return `${['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'][d.getDay()]}, ${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}`
})
const totalMinutes = computed(() => steps.value.reduce((t, s) => t + (s.done ? 0 : s.minutes), 0))

const target = computed(() => auth.user?.target_score ?? 650)
/** Bản đồ điểm: số câu đúng cần có lấy từ API, dùng chung bảng quy đổi với phần chấm bài */
const goalCorrect = ref<{ total_correct: number; correct_per_skill: number } | null>(null)
watch(target, async (score) => {
  goalCorrect.value = (await api.get('/score/target', { params: { score } })).data.data
}, { immediate: true })
const needed = computed(() => goalCorrect.value?.total_correct ?? 0)
const neededListen = computed(() => goalCorrect.value?.correct_per_skill ?? 0)
/** Ước lượng số câu đúng hiện tại từ điểm đề gần nhất (nếu có) */
const nowCorrect = computed(() => (stats.value?.latest_score ? Math.round((stats.value.latest_score / 990) * 200) : null))

const accuracyText = computed(() => (stats.value?.accuracy == null ? '—' : `${stats.value.accuracy}%`))
</script>
<template>
  <div class="_8aEwW_container">
    <div class="_8aEwW_welcome">
      <div class="_8aEwW_hello">
        <p>
          <strong>{{ greeting() }}{{ auth.user ? `, ${auth.user.name}` : '' }}</strong>
          <span class="_8aEwW_greetingDate">{{ dateShort }}<span v-if="stats?.streak">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" /></svg> {{ stats.streak }} ngày liên tiếp</span>
          </span>
        </p>
      </div>
      <div class="_8aEwW_heroChips">
        <RouterLink class="_8aEwW_heroChip _8aEwW_heroChipTarget" to="/tai-khoan">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10" /><circle cx="12" cy="12" r="6" /><circle cx="12" cy="12" r="2" /></svg>
          TOEIC {{ target }}{{ auth.user?.target_score ? '' : ' · bạn chưa chọn' }} – Đổi
        </RouterLink>
        <span class="_8aEwW_heroChip">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2" /><line x1="16" x2="16" y1="2" y2="6" /><line x1="8" x2="8" y1="2" y2="6" /><line x1="3" x2="21" y1="10" y2="10" /></svg>
          {{ examDays != null ? `Còn ${examDays} ngày tới ngày thi` : 'Chưa chọn ngày thi' }}
        </span>
      </div>
    </div>

    <!-- Bưu thiếp Hội An: bước đang cần làm -->
    <section class="_8aEwW_postcard" aria-labelledby="home-title">
      <TourButton tour="today" class="_8aEwW_tourButton" />
      <div class="_8aEwW_landscape" style="background-image: url('/journey/hoi-an.svg')" />
      <div class="_8aEwW_focusCopy">
        <template v-if="current">
          <p class="_8aEwW_eyebrow">Bước {{ currentIndex + 1 }}/3 · {{ current.eyebrow }}</p>
          <h1 id="home-title" class="_8aEwW_focusTitle">{{ current.title }}</h1>
          <div class="_8aEwW_actionRow">
            <RouterLink class="btn-primary _8aEwW_start" :to="current.to">Học ngay<span>· {{ current.minutes }} phút</span>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
            </RouterLink>
            <kbd class="_8aEwW_shortcutKeyBadge">{{ currentIndex + 1 }}</kbd>
          </div>
        </template>
        <template v-else>
          <p class="_8aEwW_eyebrow">Xong 3/3 bước</p>
          <h1 id="home-title" class="_8aEwW_focusTitle">Hôm nay bạn đã học đủ, hẹn mai nhé!</h1>
          <div class="_8aEwW_actionRow">
            <RouterLink class="btn-primary _8aEwW_start" to="/tien-do">Xem tiến độ</RouterLink>
          </div>
        </template>
      </div>
      <div class="_8aEwW_postmark"><strong>Hội An</strong><span>Đèn lồng bên sông Hoài</span></div>
    </section>

    <!-- Vé "7 ngày vòng quanh Việt Nam": mỗi ngày một Part -->
    <RouterLink class="PCwMZa_ticket" :to="`/luyen-tap/part/${stationToday.part}`">
      <span class="PCwMZa_picture" :style="{ backgroundImage: `url(${stationToday.img})` }" />
      <span>
        <strong>7 ngày vòng quanh Việt Nam</strong>
        <small>Trạm hôm nay: {{ stationToday.place }} · Part {{ stationToday.part }} {{ stationToday.name }}</small>
      </span>
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
    </RouterLink>

    <div class="_8aEwW_todayGrid">
      <section class="_8aEwW_todaySection" aria-labelledby="today-title">
        <div class="_8aEwW_dailyCard">
          <div class="_8aEwW_dailyHeader">
            <div>
              <h2 id="today-title" class="_8aEwW_dailyTitle">Lộ trình hôm nay</h2>
              <span class="_8aEwW_dailyMeta">Dự kiến {{ totalMinutes }} phút · mục tiêu {{ minutes }} phút/ngày</span>
            </div>
            <RouterLink class="_8aEwW_planLink" to="/tien-do">Tiến độ
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
            </RouterLink>
          </div>
          <div class="_8aEwW_questBar">
            <div class="_8aEwW_questTrack" role="progressbar" aria-valuemin="0" aria-valuemax="3" :aria-valuenow="doneCount">
              <span v-for="(s, i) in steps" :key="s.key" class="_8aEwW_questSeg" :data-done="s.done" :data-current="i === currentIndex" />
            </div>
            <span class="_8aEwW_questCount"><strong>{{ doneCount }}/3</strong> bước</span>
          </div>
          <ol class="_8aEwW_routineContainer">
            <li v-for="(s, i) in steps" :key="s.key" class="_8aEwW_routineStepCard" :data-completed="s.done" :data-current="i === currentIndex"
              style="cursor: pointer" @click="router.push(s.to)">
              <span class="_8aEwW_stepNode">{{ s.done ? '✓' : i + 1 }}</span>
              <div class="_8aEwW_stepBody">
                <span class="_8aEwW_stepTitleText">{{ s.title }}</span>
                <span class="_8aEwW_stepPreview">{{ s.sub }}</span>
              </div>
              <span class="_8aEwW_taskTime">{{ s.done ? 'Xong' : `${s.minutes} phút` }}</span>
            </li>
          </ol>
          <div class="_8aEwW_quickFooterRow">
            <RouterLink class="_8aEwW_quickSessionLine" to="/try">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" /></svg>
              <span class="_8aEwW_quickSessionLabel">Chỉ có ~5 phút? <strong>Phản xạ nhanh 5 câu Part 5</strong></span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
            </RouterLink>
          </div>
        </div>
      </section>

      <aside class="_8aEwW_sidebar" aria-label="Nhịp học và mục tiêu">
        <div class="_8aEwW_rhythmCard">
          <div class="_8aEwW_rhythmTop">
            <div class="_8aEwW_rhythmHeadText">
              <span class="_8aEwW_rhythmLabel">Nhịp học tuần này</span>
              <span class="_8aEwW_rhythmValue"><strong>{{ stats?.streak ?? 0 }}</strong> ngày liên tiếp</span>
            </div>
          </div>
          <div class="_8aEwW_weekStrip" role="list" aria-label="7 ngày trong tuần">
            <div v-for="d in week" :key="d.key" class="_8aEwW_weekCol" role="listitem">
              <span class="_8aEwW_weekDot" :class="{ _8aEwW_weekDotActive: d.active, _8aEwW_weekDotToday: d.today, _8aEwW_weekDotFuture: d.future }" :title="`${d.label}: ${d.active ? 'Đã học' : 'Chưa học'}`">
                <svg v-if="d.active" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12" /></svg>
              </span>
              <span class="_8aEwW_weekDay" :class="{ _8aEwW_weekDayToday: d.today }">{{ d.label }}</span>
            </div>
          </div>
        </div>

        <div class="_8aEwW_nextVisit">
          <span class="_8aEwW_nextArt" style="background-image: url('/journey/mui-dien.svg')" />
          <div>
            <span class="_8aEwW_eyebrow">Đích đến</span>
            <h2>TOEIC {{ target }}+</h2>
            <span class="_8aEwW_dailyMeta">{{ auth.user?.exam_date ? `Thi ngày ${new Date(auth.user.exam_date).toLocaleDateString('vi-VN')} · còn ${examDays} ngày` : 'Chưa chọn ngày thi' }}</span>
          </div>
          <p>Tỉ lệ đúng hiện tại: {{ accuracyText }}</p>
        </div>

        <RouterLink class="GoTIAa_travelStep" :data-done="isDone('notebook')" to="/hoc/so-tay">
          <span class="GoTIAa_travelNode"><span class="GoTIAa_travelPicture" /></span>
          <span>
            <small>Thêm · ~3 phút · giữ chuỗi</small>
            <strong>Ôn sổ tay câu sai</strong>
            <small>Làm lại câu sai trước khi xem lời giải</small>
          </span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
        </RouterLink>
      </aside>
    </div>

    <section class="_8aEwW_block" aria-labelledby="score-title">
      <div class="_8aEwW_blockHeader">
        <h2 id="score-title" class="_8aEwW_blockTitle">Tiến độ của bạn</h2>
        <RouterLink class="_8aEwW_blockLink" to="/tien-do">Thống kê chi tiết
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
        </RouterLink>
      </div>
      <section class="WhYrzq_card" aria-labelledby="score-map-title">
        <div class="WhYrzq_header">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="WhYrzq_icon"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21" /><line x1="9" x2="9" y1="3" y2="18" /><line x1="15" x2="15" y1="6" y2="21" /></svg>
          <h2 id="score-map-title" class="WhYrzq_title">Bản đồ điểm</h2>
        </div>
        <p v-if="needed" class="WhYrzq_headline">Để đạt <strong>{{ target }}</strong> bạn cần đúng khoảng <strong>{{ needed }}/200</strong> câu</p>
        <p class="WhYrzq_split">Nghe {{ neededListen }}/100 · Đọc {{ needed - neededListen }}/100 (mục tiêu của bạn)</p>
        <div class="WhYrzq_track">
          <div v-if="nowCorrect != null" class="WhYrzq_fill" :style="{ width: `${nowCorrect / 2}%` }" />
          <div class="WhYrzq_targetMark" :style="{ left: `${needed / 2}%` }" />
        </div>
        <div class="WhYrzq_legend">
          <span v-if="nowCorrect != null" class="WhYrzq_legendNow">Hiện tại: ~{{ nowCorrect }} câu</span>
          <span class="WhYrzq_legendTarget">Cần: {{ needed }} câu</span>
        </div>
        <p class="WhYrzq_gap">{{ nowCorrect != null ? `Còn thiếu khoảng ${Math.max(0, needed - nowCorrect)} câu so với mục tiêu.` : 'Làm một đề thi thử để biết bạn đang đúng khoảng bao nhiêu câu và còn thiếu bao nhiêu.' }}</p>
        <p class="WhYrzq_note">Ước tính theo bảng quy đổi điểm phổ biến. Điểm thật còn tùy độ khó từng đề.</p>
      </section>
    </section>
  </div>
</template>
