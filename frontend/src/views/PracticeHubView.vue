<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Stats } from '@/api/types'
import PracticeTabs from '@/components/PracticeTabs.vue'
import TourButton from '@/components/tour/TourButton.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { catLabel } from '@/lib/categories'
import { JOURNEY, PARTS, partInfo } from '@/lib/places'
import { topicStatus } from '@/lib/practice'
import { getStamps } from '@/lib/stamps'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

/**
 * Trang Luyện tập (markup gốc iO-g2q_* và _3hhUVa_*).
 * "Chuyên đề" của bản gốc = dạng câu (category) của mình; trạng thái từng dạng lấy từ
 * thống kê /me/stats (xem lib/practice.ts).
 */
const auth = useAuthStore()
const cats = ref<{ part: number; category: string | null; total: number }[]>([])
const stats = ref<Stats | null>(null)
const stamps = ref(getStamps())

onMounted(async () => {
  cats.value = (await api.get('/questions/categories')).data.data
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
})

const statusOf = (part: number, category: string | null) => topicStatus(stats.value, part, category)
const topics = (p: number) => cats.value.filter((c) => c.part === p && c.category)

/** Thông tin hiển thị cho mỗi Part: dòng phụ, thanh tiến độ, tông màu (data-tone) */
const partRow = (p: number) => {
  const list = topics(p).map((c) => statusOf(p, c.category))
  const started = list.filter((s) => s !== 'new').length
  const weak = list.includes('weak')
  return {
    meter: started ? list : [],
    tone: weak ? 'weak' : started ? 'learning' : 'new',
    line: !list.length ? `${cats.value.filter((c) => c.part === p).reduce((s, c) => s + c.total, 0)} câu` : started ? `Đang luyện ${started}/${list.length}` : `${list.length} chuyên đề`,
  }
}

const passedTotal = computed(() => cats.value.filter((c) => c.category && statusOf(c.part, c.category) === 'passed').length)
const topicTotal = computed(() => cats.value.filter((c) => c.category).length)

/** Gợi ý hôm nay: dạng yếu nhất (đã làm ≥ 3 câu), chưa có dữ liệu thì Part chưa có dấu */
const weakest = computed(() => [...(stats.value?.by_category ?? [])].filter((c) => c.total >= 3).sort((a, b) => a.accuracy - b.accuracy)[0])
const suggestPart = computed(() => partInfo(weakest.value?.part ?? PARTS.find((p) => !stamps.value.includes(p.part))?.part ?? 5))
const suggest = computed(() =>
  weakest.value
    ? {
        eyebrow: 'Gợi ý hôm nay · Dạng bạn sai nhiều',
        title: `Part ${weakest.value.part}: ${catLabel(weakest.value.category)}`,
        reason: `Bạn đang đúng ${weakest.value.accuracy}% (${weakest.value.correct}/${weakest.value.total} câu). Luyện thêm để kéo lên.`,
        to: { path: `/luyen-tap/part/${weakest.value.part}`, query: { category: weakest.value.category } },
      }
    : {
        eyebrow: 'Gợi ý hôm nay · Trạm chưa đi qua',
        title: `Part ${suggestPart.value.part}: ${suggestPart.value.name}`,
        reason: suggestPart.value.desc,
        to: { path: `/luyen-tap/part/${suggestPart.value.part}` },
      },
)

const groups = [
  { key: 'listening', title: 'Luyện Nghe', sub: 'Part 1–4', icon: I.headphones },
  { key: 'reading', title: 'Luyện Đọc', sub: 'Part 5–7', icon: I.bookOpen },
]
const extras = [
  { to: '/try', icon: I.zap, title: 'Phản xạ 5 câu Part 5', text: 'Khởi động nhanh, chấm từng câu' },
  { to: '/hoc/quiz?mode=sprint', icon: I.clock, title: 'Nước rút 60 giây', text: 'Chọn nghĩa từ vựng đua với đồng hồ' },
  { to: '/ngan-hang', icon: I.book, title: 'Ngân hàng Part 5', text: 'Lọc theo dạng, xem lời giải ngay' },
  { to: '/de-thi', icon: I.flag, title: 'Thi thử 200 câu', text: 'Đủ 7 Part, có đồng hồ 120 phút' },
]
</script>

<template>
  <PracticeTabs />
  <div class="iO-g2q_container">
    <header class="iO-g2q_head">
      <h1 class="iO-g2q_title">Luyện tập</h1>
      <p class="iO-g2q_progressNote">
        {{ auth.user?.target_score ? `Mục tiêu ${auth.user.target_score}` : 'Luyện theo Part' }}<span>{{ passedTotal }}/{{ topicTotal }} chuyên đề đạt mốc</span>
      </p>
      <TourButton tour="practice" class="s2VTia_launch" />
    </header>

    <section class="iO-g2q_picks" aria-label="Gợi ý luyện hôm nay">
      <div class="iO-g2q_suggest">
        <RouterLink class="iO-g2q_smartCard" :to="suggest.to">
          <span class="iO-g2q_railway" aria-hidden="true" />
          <span class="iO-g2q_smartText">
            <span class="iO-g2q_smartEyebrow">{{ suggest.eyebrow }}</span>
            <span class="iO-g2q_smartTitle">{{ suggest.title }}</span>
            <span class="iO-g2q_smartReason" data-intro="false">{{ suggest.reason }}</span>
          </span>
          <span class="iO-g2q_smartMeta"><TmIcon :d="I.clock" :size="16" /> khoảng 10 phút</span>
          <span class="iO-g2q_smartCta">Bắt đầu <TmIcon :d="I.arrowRight" :size="16" /></span>
        </RouterLink>
      </div>
    </section>

    <section class="_3hhUVa_block" aria-labelledby="skill-map-title">
      <h2 id="skill-map-title" class="_3hhUVa_heading">Tự chọn bài luyện</h2>
      <div class="_3hhUVa_mapGrid">
        <div v-for="g in groups" :key="g.key" class="_3hhUVa_group" :data-section="g.key">
          <h3 class="_3hhUVa_groupHead"><TmIcon :d="g.icon" :size="18" /> {{ g.title }} <small>{{ g.sub }}</small></h3>
          <ul class="_3hhUVa_partList">
            <li v-for="p in PARTS.filter((x) => x.skill === g.key)" :key="p.part">
              <RouterLink class="_3hhUVa_partMain" :data-tone="partRow(p.part).tone" :aria-label="`Part ${p.part}: ${p.name}`" :to="`/luyen-tap/part/${p.part}`">
                <span class="_3hhUVa_landscape" aria-hidden="true" :style="{ backgroundImage: `url(${JOURNEY[p.part]})` }" />
                <span class="_3hhUVa_partInfo">
                  <span class="_3hhUVa_number">Part {{ p.part }}<span class="_3hhUVa_place"> · {{ p.place }}</span></span>
                  <strong>{{ p.name }}</strong>
                  <span class="_3hhUVa_line">{{ partRow(p.part).line }}{{ stamps.includes(p.part) ? ' · đã có dấu' : '' }}</span>
                  <span v-if="partRow(p.part).meter.length" class="_3hhUVa_meter" aria-hidden="true">
                    <i v-for="(s, i) in partRow(p.part).meter" :key="i" :data-status="s" />
                  </span>
                </span>
                <TmIcon :d="I.arrowRight" :size="18" />
              </RouterLink>
            </li>
          </ul>
          <div v-if="g.key === 'reading'" class="_3hhUVa_collection" role="group" aria-label="Bảy bưu thiếp luyện tập">
            <strong>{{ stamps.length }}/7</strong>
            <span><b>Dấu bưu thiếp</b><small>Hoàn thành một lượt luyện ở mỗi Part để nhận dấu của trạm đó.</small></span>
          </div>
        </div>
      </div>
    </section>

    <section class="iO-g2q_extraSection" aria-labelledby="extra-practice-title">
      <h2 id="extra-practice-title" class="iO-g2q_extraHeading">Luyện tăng tốc &amp; thử sức</h2>
      <div class="iO-g2q_extraGrid">
        <RouterLink v-for="x in extras" :key="x.to" class="iO-g2q_dictLink" :to="x.to">
          <span class="iO-g2q_dictIcon" aria-hidden="true"><TmIcon :d="x.icon" :size="20" /></span>
          <span class="iO-g2q_dictText"><strong>{{ x.title }}</strong><small>{{ x.text }}</small></span>
          <TmIcon class="iO-g2q_dictArrow" :d="I.arrowRight" :size="18" />
        </RouterLink>
      </div>
    </section>
    <div class="iO-g2q_panelTop" aria-hidden="true" />
  </div>
</template>
