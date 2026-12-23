<script setup lang="ts">
import TourButton from '@/components/tour/TourButton.vue'
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Stats } from '@/api/types'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { catHint, catLabel, isVocabCategory } from '@/lib/categories'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'

/**
 * Markup hcFylG_* và bưu thiếp zbRorW_* chép từ trang /ngu-phap gốc.
 * Ngữ pháp Part 5–6, chia 3 chặng theo mức độ hay gặp trong kho đề:
 * chủ điểm chiếm nhiều câu nhất học trước. Trạng thái mỗi chủ điểm lấy từ tỉ lệ đúng của bạn.
 */
const auth = useAuthStore()
const cats = ref<{ part: number; category: string | null; total: number }[]>([])
const stats = ref<Stats | null>(null)
const filter = ref<'all' | 'new' | 'weak' | 'practicing' | 'solid'>('all')
const search = ref('')

onMounted(async () => {
  cats.value = (await api.get('/questions/categories')).data.data
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
})

/** Gộp các dạng cùng tên ở Part 5 và 6 (gộp cả tên tiếng Anh/Việt trùng nghĩa theo nhãn hiển thị) */
const topics = computed(() => {
  const map = new Map<string, { label: string; hint: string; total: number; parts: Set<number>; raw: { part: number; category: string; total: number }[] }>()
  for (const c of cats.value) {
    if (![5, 6].includes(c.part) || !c.category || isVocabCategory(c.category)) continue
    const label = catLabel(c.category)
    const row = map.get(label) ?? { label, hint: catHint(c.category), total: 0, parts: new Set<number>(), raw: [] }
    row.total += c.total
    row.parts.add(c.part)
    row.raw.push({ part: c.part, category: c.category, total: c.total })
    map.set(label, row)
  }
  const all = [...map.values()].sort((a, b) => b.total - a.total)
  const sum = all.reduce((s, t) => s + t.total, 0) || 1
  return all.map((t) => {
    const done = stats.value?.by_category.filter((s) => t.raw.some((r) => r.part === s.part && r.category === s.category)) ?? []
    const answered = done.reduce((s, d) => s + d.total, 0)
    const acc = answered ? Math.round((100 * done.reduce((s, d) => s + d.correct, 0)) / answered) : null
    const status: keyof typeof STATUS = acc === null ? 'new' : acc < 60 ? 'weak' : acc < 80 ? 'practicing' : 'solid'
    // dạng có nhiều câu nhất trong nhóm: luyện theo dạng đó
    const main = [...t.raw].sort((a, b) => b.total - a.total)[0]!
    return { ...t, share: t.total / sum, acc, status, main }
  })
})

const STATUS = {
  new: { label: 'Chưa học', tone: 'hcFylG_toneMuted' },
  weak: { label: 'Cần củng cố', tone: 'hcFylG_toneAlert' },
  practicing: { label: 'Đang luyện', tone: 'hcFylG_toneWarn' },
  solid: { label: 'Nắm chắc', tone: 'hcFylG_toneGood' },
} as const

const plain = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase()
const shown = computed(() => topics.value.filter((t) => (filter.value === 'all' || t.status === filter.value)
  && (!search.value || plain(t.label + ' ' + t.hint).includes(plain(search.value)))))

const STAGES = [
  { n: 1, title: 'Nền tảng hay gặp nhất', goal: '450+', img: '/journey/dong-ho.svg', test: 'Nền tảng', desc: 'Mỗi chủ điểm chiếm trên 8% số câu ngữ pháp trong kho đề. Học trước tiên.', min: 0.08, max: 1 },
  { n: 2, title: 'Gặp thường xuyên', goal: '650+', img: '/journey/hoi-an.svg', test: 'Trọng tâm Part 5–6', desc: 'Từ 1% đến 8% số câu: xuất hiện gần như đề nào cũng có.', min: 0.01, max: 0.08 },
  { n: 3, title: 'Ít gặp hơn', goal: '800+', img: '/journey/sa-pa.svg', test: 'Nâng cao & bẫy khó', desc: 'Dưới 1% số câu, nhưng hay là câu phân loại điểm cao.', min: 0, max: 0.01 },
]
const stages = computed(() => STAGES.map((s) => ({
  ...s,
  items: shown.value.filter((t) => t.share >= s.min && t.share < s.max),
  learned: topics.value.filter((t) => t.share >= s.min && t.share < s.max && t.status !== 'new').length,
  size: topics.value.filter((t) => t.share >= s.min && t.share < s.max).length,
})))
const learned = computed(() => topics.value.filter((t) => t.status !== 'new').length)
const nextTopic = computed(() => topics.value.find((t) => t.status === 'new' || t.status === 'weak'))
const count = (k: string) => (k === 'all' ? topics.value.length : topics.value.filter((t) => t.status === k).length)
const practiceLink = (t: { main: { part: number; category: string } }) => ({ path: `/luyen-tap/part/${t.main.part}`, query: { category: t.main.category } })
const RING = 2 * Math.PI * 26
/** Câu/đề: số câu của chủ điểm chia cho số đề trong kho (ước lượng tần suất như cột bên phải bản gốc) */
const perTest = (total: number) => { const v = total / Math.max(testCount.value, 1); return v < 1 ? '<1' : String(Math.round(v)) }
const testCount = ref(0)
onMounted(async () => { testCount.value = (await api.get('/tests')).data.data.length })
</script>

<template>
  <LearnTabs />
  <div class="hcFylG_container" data-grammar-hub="true">
    <div class="zbRorW_postcard" data-scene="dong-ho">
      <div class="zbRorW_cover">
        <div class="zbRorW_copy">
          <header class="hcFylG_headRow">
            <TourButton tour="grammar" class="s2VTia_launch" />
            <div class="hcFylG_head">
              <h1 class="hcFylG_title">Ngữ pháp TOEIC</h1>
              <p class="hcFylG_subtitle">{{ topics.length }} chủ điểm Part 5–6 trong 3 chặng · luyện bằng câu thật trong đề.</p>
            </div>
          </header>
        </div>
        <RouterLink class="zbRorW_view" :to="{ path: '/luyen-tap/part/5', query: { size: 1 } }" aria-label="Thử 1 câu Part 5">
          <span class="zbRorW_landscape" style="background-image: url('/journey/dong-ho.svg')" />
          <span class="zbRorW_location"><TmIcon :d="I.mapPin" :size="14" /> Tranh Đông Hồ</span>
          <span class="zbRorW_postage" aria-hidden="true"><LogoMark :size="40" /></span>
          <span class="zbRorW_open">Thử 1 câu <TmIcon :d="I.chevronDown" /></span>
        </RouterLink>
      </div>
    </div>

    <div class="hcFylG_hubLayout">
      <div class="hcFylG_hubMain">
        <div class="hcFylG_filterBar">
          <div class="hcFylG_filterChips" role="group" aria-label="Lọc trạng thái chủ điểm">
            <button v-for="k in ['all', 'new', 'weak', 'practicing', 'solid'] as const" :key="k" type="button" class="hcFylG_filterChip" :aria-pressed="filter === k" @click="filter = k">
              {{ k === 'all' ? 'Tất cả' : STATUS[k].label }} ({{ count(k) }})
            </button>
          </div>
          <select v-model="filter" class="hcFylG_mobileFilter" aria-label="Lọc trạng thái chủ điểm">
            <option v-for="k in ['all', 'new', 'weak', 'practicing', 'solid'] as const" :key="k" :value="k">{{ k === 'all' ? 'Tất cả' : STATUS[k].label }} ({{ count(k) }})</option>
          </select>
          <label class="hcFylG_searchWrap">
            <TmIcon :d="I.search" />
            <input v-model="search" type="search" class="hcFylG_searchInput" placeholder="Tìm quy tắc" aria-label="Tìm chủ điểm ngữ pháp" />
          </label>
        </div>

        <section v-for="s in stages" :key="s.n" class="hcFylG_group" :aria-labelledby="`g-${s.n}`">
          <div class="hcFylG_groupHead">
            <span class="zbRorW_stamp" aria-hidden="true" :style="{ backgroundImage: `url(${s.img})` }" />
            <div>
              <div class="hcFylG_stageBandRow"><span class="hcFylG_stageBand">Chặng {{ s.n }} · Mục tiêu {{ s.goal }}</span></div>
              <h2 :id="`g-${s.n}`" class="hcFylG_groupTitle">{{ s.title }}</h2>
              <p class="hcFylG_groupNote">{{ s.desc }}</p>
            </div>
            <span class="hcFylG_groupCount">{{ s.learned }}/{{ s.size }}</span>
          </div>
          <ul class="hcFylG_rows">
            <li v-for="(t, i) in s.items" :key="t.label">
              <RouterLink class="hcFylG_row" :to="practiceLink(t)">
                <span class="hcFylG_tile" :class="STATUS[t.status].tone" aria-hidden="true">
                  <span v-if="t.status === 'new'" class="hcFylG_tileNum">{{ i + 1 }}</span>
                  <TmIcon v-else :d="t.status === 'solid' ? I.check : I.bookOpen" :size="16" />
                </span>
                <span class="hcFylG_rowBody">
                  <span class="hcFylG_rowTitle">{{ t.label }}</span>
                  <span class="hcFylG_rowMeta">
                    <span class="hcFylG_rowStatus" :class="STATUS[t.status].tone">{{ STATUS[t.status].label }}<template v-if="t.acc !== null"> · {{ t.acc }}%</template></span>
                    <span class="hcFylG_rowSub">{{ t.hint || `Part ${[...t.parts].join(', ')}` }}</span>
                  </span>
                </span>
                <span class="hcFylG_freq" :title="`${t.total} câu trong kho đề`"><b>{{ perTest(t.total) }}</b><small>câu/đề</small></span>
              </RouterLink>
            </li>
          </ul>
          <RouterLink class="hcFylG_checkpointRow" :to="{ path: '/luyen-tap/part/5', query: { size: 10 } }">
            <span class="hcFylG_checkpointIcon" aria-hidden="true"><TmIcon :d="I.award" /></span>
            <span class="hcFylG_checkpointBody">
              <strong>Kiểm tra chặng {{ s.n }} · {{ s.test }}</strong>
              <span>10 câu tổng hợp Part 5 · chấm ngay sau khi làm</span>
            </span>
            <TmIcon :d="I.chevronRight" />
          </RouterLink>
        </section>

        <nav class="hcFylG_moreLinks" aria-label="Học thêm">
          <RouterLink class="hcFylG_moreCard" to="/hoc">
            <span class="hcFylG_tile hcFylG_toneInfo" aria-hidden="true"><TmIcon :d="I.bookOpen" :size="16" /></span>
            <span class="hcFylG_rowBody"><span class="hcFylG_rowTitle">Từ vựng công sở</span><span class="hcFylG_rowSub">Nhiều câu Part 5, 6 là câu từ vựng, không phải ngữ pháp</span></span>
            <TmIcon :d="I.chevronRight" />
          </RouterLink>
          <RouterLink class="hcFylG_moreCard" to="/hoc/meo-thi">
            <span class="hcFylG_tile hcFylG_toneWarn" aria-hidden="true"><TmIcon :d="I.tip" :size="16" /></span>
            <span class="hcFylG_rowBody"><span class="hcFylG_rowTitle">Mẹo giải nhanh</span><span class="hcFylG_rowSub">Mẹo và bẫy đề rút ra từ từng câu trong kho đề</span></span>
            <TmIcon :d="I.chevronRight" />
          </RouterLink>
        </nav>
      </div>

      <aside class="hcFylG_progressRail" aria-label="Tiến độ học tập">
        <section class="hcFylG_hero">
          <details class="hcFylG_progressDetails">
            <summary class="hcFylG_heroTop">
              <svg width="64" height="64" viewBox="0 0 64 64" aria-hidden="true">
                <circle cx="32" cy="32" r="26" class="hcFylG_ringTrack" />
                <circle cx="32" cy="32" r="26" class="hcFylG_ringValue" :stroke-dasharray="`${topics.length ? (RING * learned) / topics.length : 0} ${RING}`" transform="rotate(-90 32 32)" />
                <text x="32" y="37" text-anchor="middle" class="hcFylG_ringText">{{ learned }}/{{ topics.length }}</text>
              </svg>
              <span class="hcFylG_heroText">
                <span class="hcFylG_heroTitle">Tiến độ từng chặng</span>
                <span class="hcFylG_heroSub">Đã học {{ learned }}/{{ topics.length }} chủ điểm</span>
              </span>
              <TmIcon :d="I.chevronDown" />
            </summary>
            <p class="hcFylG_heroSub">Một chủ điểm tính là đã học khi bạn đã làm ít nhất một câu dạng đó trong đề hoặc phần luyện tập.</p>
            <div class="hcFylG_railGroups">
              <div v-for="s in stages" :key="s.n" class="hcFylG_railGroupRow">
                <div class="hcFylG_railGroupMeta"><span>{{ s.title }}</span><b>{{ s.learned }}/{{ s.size }}</b></div>
                <div class="hcFylG_railBarTrack" aria-hidden="true"><div class="hcFylG_railBarFill" :style="{ width: `${s.size ? (100 * s.learned) / s.size : 0}%` }" /></div>
              </div>
            </div>
          </details>
          <RouterLink v-if="nextTopic" class="hcFylG_nextCta" :to="practiceLink(nextTopic)">
            <span class="hcFylG_nextText">
              <small>{{ nextTopic.status === 'weak' ? 'Cần củng cố' : 'Chủ điểm tiếp theo' }} · {{ Math.min(nextTopic.total, 10) }} câu</small>
              <strong>{{ nextTopic.label }}</strong>
            </span>
            <span class="hcFylG_nextGo" aria-hidden="true"><TmIcon :d="I.arrowRight" /></span>
          </RouterLink>
          <RouterLink class="hcFylG_placementBtn" :to="{ path: '/luyen-tap/part/5', query: { size: 10 } }">
            <TmIcon :d="I.target" />
            <span>Tìm bài phù hợp · 10 câu</span>
          </RouterLink>
        </section>
      </aside>
    </div>
  </div>
</template>
