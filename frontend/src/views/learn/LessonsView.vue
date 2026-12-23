<script setup lang="ts">
import TourButton from '@/components/tour/TourButton.vue'
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Stats } from '@/api/types'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { catHint, catLabel } from '@/lib/categories'
import { JOURNEY, PARTS, partInfo } from '@/lib/places'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'

/**
 * Bài học theo Part (markup NFXbNW_* và bưu thiếp zbRorW_* chép từ trang /bai-hoc gốc).
 * Bản gốc có bài học soạn sẵn; dự án mình lấy "bài" là các dạng câu (category) trong ngân hàng câu hỏi,
 * bấm vào là luyện riêng dạng đó. Đã đăng nhập thì ô số bên trái đổi màu theo tỉ lệ đúng.
 */
const auth = useAuthStore()
const cats = ref<{ part: number; category: string | null; total: number }[]>([])
const stats = ref<Stats | null>(null)
const search = ref('')
const filter = ref('all')

onMounted(async () => {
  cats.value = (await api.get('/questions/categories')).data.data
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
})

const plain = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase()
const acc = (part: number, category: string | null) => stats.value?.by_category.find((c) => c.part === part && c.category === category)

/** Mỗi Part kèm danh sách dạng câu đã lọc theo ô tìm kiếm và bộ lọc */
const parts = computed(() => PARTS.map((p) => {
  const all = cats.value.filter((c) => c.part === p.part && c.category)
  const rows = all.filter((c) => {
    if (search.value && !plain(`${catLabel(c.category)} ${c.category} ${p.name}`).includes(plain(search.value))) return false
    if (filter.value === 'new') return !acc(p.part, c.category)
    if (filter.value === 'done') return !!acc(p.part, c.category)
    return true
  })
  const done = all.filter((c) => acc(p.part, c.category)).length
  return { ...p, all, rows, done }
}).filter((p) => p.rows.length && (filter.value !== 'listening' || p.skill === 'listening') && (filter.value !== 'reading' || p.skill === 'reading')))

const chapters = computed(() => [
  { skill: 'listening', title: 'Nghe hiểu', icon: I.headphones, parts: parts.value.filter((p) => p.skill === 'listening') },
  { skill: 'reading', title: 'Đọc hiểu', icon: I.bookOpen, parts: parts.value.filter((p) => p.skill === 'reading') },
].filter((c) => c.parts.length))

const total = computed(() => cats.value.filter((c) => c.category).length)
const doneAll = computed(() => stats.value?.by_category.length ?? 0)
/** Bài gợi ý: dạng câu đầu tiên chưa luyện */
const next = computed(() => {
  for (const p of PARTS) {
    const c = cats.value.find((x) => x.part === p.part && x.category && !acc(p.part, x.category))
    if (c) return { part: p.part, category: c.category!, total: c.total }
  }
  return null
})
const nextPart = computed(() => partInfo(next.value?.part ?? 1))

/** Màu ô trạng thái theo tỉ lệ đúng (class tone của CSS gốc) */
function tone(part: number, category: string | null) {
  const a = acc(part, category)
  if (!a) return 'NFXbNW_toneMuted'
  return a.accuracy >= 80 ? 'NFXbNW_toneGood' : a.accuracy >= 50 ? 'NFXbNW_toneInfo' : 'NFXbNW_toneAlert'
}
</script>

<template>
  <LearnTabs />
  <div class="NFXbNW_page">
    <div class="NFXbNW_hubShell">
      <header class="NFXbNW_hubHeader">
        <h1 class="NFXbNW_hubPageTitle">Bài học theo Part</h1>
        <span class="NFXbNW_hubCount">Đã học {{ doneAll }}/{{ total }} bài</span>
        <TourButton tour="lessons" class="s2VTia_launch" />
      </header>

      <div v-if="next" class="zbRorW_postcard" data-scene="delta">
        <div class="zbRorW_cover">
          <div class="zbRorW_copy">
            <RouterLink class="NFXbNW_nextCta" :to="{ path: `/luyen-tap/part/${next.part}`, query: { category: next.category } }">
              <span class="NFXbNW_nextText">
                <span class="NFXbNW_nextMeta"><TmIcon :d="I.clock" :size="14" /> Part {{ next.part }} · {{ next.total }} câu trong kho</span>
                <strong>Part {{ next.part }}: {{ catLabel(next.category) }}</strong>
                <span>{{ catHint(next.category) || nextPart.desc }}</span>
              </span>
              <span class="NFXbNW_nextGo">Bắt đầu học <TmIcon :d="I.arrowRight" /></span>
            </RouterLink>
          </div>
          <RouterLink class="zbRorW_view" :to="{ path: `/luyen-tap/part/${next.part}`, query: { size: 1 } }" :aria-label="`Thử 1 câu Part ${next.part}`">
            <span class="zbRorW_landscape" :style="{ backgroundImage: `url(${JOURNEY[next.part]})` }" />
            <span class="zbRorW_location"><TmIcon :d="I.mapPin" :size="14" /> {{ nextPart.place }}</span>
            <span class="zbRorW_postage" aria-hidden="true"><LogoMark :size="40" /></span>
            <span class="zbRorW_open">Thử 1 câu <TmIcon :d="I.chevronDown" /></span>
          </RouterLink>
        </div>
      </div>

      <div class="NFXbNW_hubMain">
        <div class="NFXbNW_filterBar">
          <label class="NFXbNW_searchWrap">
            <TmIcon :d="I.search" />
            <input v-model="search" type="search" class="NFXbNW_searchInput" placeholder="Tìm bài học" aria-label="Tìm bài học theo Part" />
          </label>
          <select v-model="filter" class="NFXbNW_lessonFilter" aria-label="Lọc bài học">
            <option value="all">Tất cả ({{ total }})</option>
            <option value="listening">Nghe P1–4</option>
            <option value="reading">Đọc P5–7</option>
            <option v-if="auth.isLoggedIn" value="new">Chưa học</option>
            <option v-if="auth.isLoggedIn" value="done">Đã học</option>
          </select>
        </div>

        <div class="NFXbNW_partStack">
          <section v-for="ch in chapters" :key="ch.skill" class="NFXbNW_chapter" :data-skill="ch.skill">
            <header class="NFXbNW_chapterHead">
              <TmIcon :d="ch.icon" :size="18" />
              <h2>{{ ch.title }}</h2>
              <span>{{ ch.parts.reduce((s, p) => s + p.done, 0) }}/{{ ch.parts.reduce((s, p) => s + p.all.length, 0) }} bài</span>
            </header>
            <details v-for="p in ch.parts" :id="`part-${p.part}`" :key="p.part" class="NFXbNW_partGroup" :class="`NFXbNW_p${p.part}`" :open="p.part === 1 || !!search">
              <summary class="NFXbNW_partGroupHead">
                <span class="zbRorW_stamp" aria-hidden="true" :style="{ backgroundImage: `url(${JOURNEY[p.part]})` }" />
                <div class="NFXbNW_partGroupIdentity">
                  <span class="NFXbNW_partBadge">Part {{ p.part }} · {{ p.place }}</span>
                  <h3 class="NFXbNW_partGroupTitle">{{ p.name }}</h3>
                </div>
                <div class="NFXbNW_partGroupProgress">
                  <span class="NFXbNW_partGroupCount">{{ p.done }}/{{ p.all.length }}</span>
                  <div class="NFXbNW_partMiniTrack" aria-hidden="true"><span :style="{ width: `${p.all.length ? (100 * p.done) / p.all.length : 0}%` }" /></div>
                </div>
                <TmIcon :d="I.chevronDown" :size="18" />
              </summary>
              <ul class="NFXbNW_lessonRows">
                <li v-for="(c, i) in p.rows" :key="c.category!">
                  <RouterLink class="NFXbNW_lessonRow" :to="{ path: `/luyen-tap/part/${p.part}`, query: { category: c.category } }">
                    <span class="NFXbNW_statusTile" :class="tone(p.part, c.category)" aria-hidden="true">
                      <TmIcon v-if="acc(p.part, c.category)" :d="I.check" :size="16" />
                      <span v-else class="NFXbNW_tileNum">{{ i + 1 }}</span>
                    </span>
                    <span class="NFXbNW_lessonRowBody">
                      <span class="NFXbNW_lessonRowTitle">{{ catLabel(c.category) }}</span>
                      <span v-if="catHint(c.category)" class="NFXbNW_lessonRowTagline">{{ catHint(c.category) }}</span>
                      <span class="NFXbNW_lessonRowMeta">
                        <span v-if="acc(p.part, c.category)" class="NFXbNW_bandPill NFXbNW_band650">Đúng {{ acc(p.part, c.category)!.accuracy }}%</span>
                        <span class="NFXbNW_metaChip"><TmIcon :d="I.clock" :size="13" /> {{ Math.max(2, Math.round(Math.min(c.total, 10) * 0.6)) }} phút · {{ Math.min(c.total, 10) }} câu thử</span>
                      </span>
                    </span>
                    <span class="NFXbNW_lessonRowRight">
                      <span class="NFXbNW_freq" :title="`${c.total} câu dạng này trong kho đề`"><b>{{ c.total }}</b><small>câu</small></span>
                      <TmIcon :d="I.chevronRight" class="NFXbNW_rowChev" />
                    </span>
                  </RouterLink>
                </li>
              </ul>
            </details>
          </section>
        </div>
      </div>
    </div>
  </div>
</template>
