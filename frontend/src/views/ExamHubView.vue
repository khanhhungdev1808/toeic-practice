<script setup lang="ts">
import TourButton from '@/components/tour/TourButton.vue'
import { computed, onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Attempt, Test } from '@/api/types'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useAsync } from '@/composables/useAsync'
import { timeAgo } from '@/lib/daily'
import { nextOf, sectionLabel, SECTIONS, sourceOf, SOURCES } from '@/lib/testSources'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

/**
 * Trang "Đề thi" (markup gốc iO-g2q_*, wy9WBa_*): thẻ thi thử full, bài vừa làm, các kiểu thi ngắn,
 * kết quả gần đây và danh sách đề có lọc + phân trang. "Kho đề" (theo bộ) là trang con /de-thi/kho.
 * Bản gốc có thêm thi hằng tháng, rủ bạn thi và bảng điểm người khác: app chạy cá nhân nên không làm,
 * chỗ bảng điểm hiện kết quả của chính người học.
 */
const PAGE_SIZE = 9
const auth = useAuthStore()
const tests = ref<Test[]>([])
const attempts = ref<Attempt[]>([])
const scope = ref('all')
const search = ref('')
const status = ref<'' | 'new' | 'doing' | 'done'>('')
const page = ref(1)

const { loading, error, run } = useAsync(async () => {
  tests.value = (await api.get('/tests')).data.data
  if (auth.isLoggedIn) attempts.value = (await api.get('/attempts')).data.data
})
onMounted(run)

const fullTests = computed(() => tests.value.filter((t) => (t.questions_count ?? 0) >= 200))
const nextFull = computed(() => nextOf(fullTests.value.length ? fullTests.value : tests.value))
const doneCount = computed(() => tests.value.filter((t) => t.attempts_count).length)
const last = computed(() => attempts.value[0])
const recent = computed(() => attempts.value.slice(0, 3))
const scoreText = (a: Attempt) => {
  if (a.total_score !== null) return { score: a.total_score, max: '/990' }
  const one = a.listening_score ?? a.reading_score
  return one !== null ? { score: one, max: '/495' } : { score: a.correct_count ?? 0, max: `/${a.total_questions}` }
}

/** Thẻ kiểu thi ngắn: mở phòng chờ của đề nên làm tiếp, có đủ Part cho kiểu đó */
const modes = computed(() =>
  ([
    { key: 'lc', icon: I.headphones },
    { key: 'rc', icon: I.bookOpen },
    { key: 'mini', icon: I.clock },
  ] as const)
    .map((m) => {
      const info = SECTIONS[m.key]
      const fit = (list: Test[]) => list.filter((t) => Object.keys(t.parts ?? {}).some((p) => info.parts(Number(p))))
      const test = nextOf(fit(fullTests.value).length ? fit(fullTests.value) : fit(tests.value))
      return { ...m, ...info, test }
    })
    .filter((m) => m.test),
)

const plain = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase()
const stateOf = (t: Test) => (t.in_progress ? 'doing' : t.attempts_count ? 'done' : 'new')
const scopes = computed(() => [
  { key: 'all', label: 'Tất cả', count: tests.value.length },
  ...SOURCES.map((s) => ({ key: s.key, label: s.label, count: tests.value.filter((t) => s.test(t.slug)).length })).filter((s) => s.count),
])
const filtered = computed(() =>
  SOURCES.flatMap((s) => tests.value.filter((t) => s.test(t.slug))).filter(
    (t) => (scope.value === 'all' || sourceOf(t).key === scope.value) && (!status.value || stateOf(t) === status.value) && (!search.value || plain(t.title).includes(plain(search.value))),
  ),
)
watch([scope, status, search], () => (page.value = 1))
const pageCount = computed(() => Math.max(1, Math.ceil(filtered.value.length / PAGE_SIZE)))
const from = computed(() => (page.value - 1) * PAGE_SIZE)
/** Đề của trang hiện tại, gom theo bộ để có tiêu đề nhóm như bản gốc */
const groups = computed(() => {
  const shown = filtered.value.slice(from.value, from.value + PAGE_SIZE)
  return SOURCES.map((s) => ({ ...s, total: filtered.value.filter((t) => s.test(t.slug)).length, items: shown.filter((t) => s.test(t.slug)) })).filter((g) => g.items.length)
})
/** 1 … 4 5 6 … 10: luôn có trang đầu, trang cuối và hai bên trang đang xem */
const pageList = computed(() => {
  const keep = [...new Set([1, page.value - 1, page.value, page.value + 1, pageCount.value])].filter((n) => n >= 1 && n <= pageCount.value).sort((a, b) => a - b)
  return keep.flatMap((n, i) => (i && n - keep[i - 1]! > 1 ? [0, n] : [n]))
})

const tileNum = (t: Test) => t.title.match(/(\d+)\s*(\(|$)/)?.[1] ?? String(tests.value.indexOf(t) + 1)
const KIND = { new: 'new', doing: 'inprogress', done: 'done' } as const
const CHIP = { new: '', doing: 'GLHxua_chip_inprogress', done: 'GLHxua_chip_done' } as const
const STATE_LABEL = { new: 'Chưa làm', doing: 'Đang làm', done: 'Đã làm' } as const
const GO_LABEL = { new: 'Làm đề', doing: 'Làm tiếp', done: 'Làm lại' } as const
</script>

<template>
  <div class="iO-g2q_container">
    <header class="iO-g2q_head"><h1 class="iO-g2q_title">Đề thi</h1><TourButton tour="exam" class="s2VTia_launch" /></header>
    <p v-if="error" class="_4cx38G_empty">Không tải được danh sách đề: {{ error }}</p>
    <p v-else-if="loading && !tests.length" class="_4cx38G_empty">Đang tải đề...</p>

    <section v-else class="wy9WBa_hub">
      <div class="zbRorW_postcard" data-scene="khue-van">
        <div class="zbRorW_cover">
          <div class="zbRorW_copy">
            <div class="wy9WBa_hero">
              <div class="wy9WBa_heroLead">
                <span class="wy9WBa_heroEyebrow"><TmIcon :d="I.zap" :size="14" /> {{ fullTests.length }} đề full · chấm điểm ngay</span>
                <h2 class="wy9WBa_heroTitle">Thi thử TOEIC <span class="wy9WBa_heroAccent">120 phút</span></h2>
                <p class="wy9WBa_heroNote">Nghe 45 phút · Đọc 75 phút. Xem điểm và lời giải sau khi nộp.</p>
              </div>
              <div class="wy9WBa_heroActions">
                <RouterLink v-if="nextFull" class="wy9WBa_heroCta" :to="`/de-thi/${nextFull.slug}`">Full test {{ nextFull.questions_count }} câu <TmIcon :d="I.arrowRight" :size="18" /></RouterLink>
              </div>
            </div>
          </div>
          <RouterLink class="zbRorW_view" to="/try" aria-label="Thử 5 câu Part 5">
            <span class="zbRorW_landscape" style="background-image: url('/journey/khue-van.svg')" />
            <span class="zbRorW_location"><TmIcon :d="I.mapPin" :size="14" /> Khuê Văn Các</span>
            <span class="zbRorW_postage" aria-hidden="true"><LogoMark :size="40" /></span>
            <span class="zbRorW_open">Thử 5 câu <TmIcon :d="I.chevronRight" /></span>
          </RouterLink>
        </div>
      </div>

      <RouterLink v-if="last" class="wy9WBa_lastPaper" :to="`/ket-qua/${last.id}`">
        <span>
          <b>{{ last.test?.title }}{{ sectionLabel(last.section) ? ` · ${sectionLabel(last.section)}` : '' }}</b>
          <small>{{ new Date(last.submitted_at!).toLocaleDateString('vi-VN') }} · {{ last.correct_count }}/{{ last.total_questions }} câu đúng</small>
        </span>
        <strong>Xem lại bài <TmIcon :d="I.arrowRight" :size="16" /></strong>
      </RouterLink>

      <details v-if="modes.length" class="wy9WBa_formats" open>
        <summary>Thi từng phần và đề ngắn</summary>
        <div class="wy9WBa_modes">
          <RouterLink v-for="m in modes" :key="m.key" class="wy9WBa_mode" :to="{ path: `/de-thi/${m.test!.slug}`, query: { section: m.key } }">
            <span class="wy9WBa_modeIcon"><TmIcon :d="m.icon" :size="20" /></span>
            <span class="wy9WBa_modeText"><strong>{{ m.title }}</strong><small>{{ m.questions }} · {{ m.minutes }} phút</small></span>
            <TmIcon :d="I.arrowRight" :size="16" />
          </RouterLink>
        </div>
      </details>

      <section v-if="recent.length" class="_4yM5CW_strip" aria-label="Kết quả thi thử gần đây">
        <div class="_4yM5CW_header"><span class="_4yM5CW_title"><TmIcon :d="I.trophy" :size="18" /> Kết quả thi thử của bạn</span></div>
        <ul class="_4yM5CW_list">
          <li v-for="a in recent" :key="a.id" class="_4yM5CW_item">
            <RouterLink :to="`/ket-qua/${a.id}`" style="display: contents">
              <span class="_4yM5CW_author">{{ sectionLabel(a.section) || 'Thi cả đề' }}</span>
              <span class="_4yM5CW_score"><b>{{ scoreText(a).score }}</b>{{ scoreText(a).max }}</span>
              <span class="_4yM5CW_test">{{ a.test?.title }}</span>
              <span class="_4yM5CW_age">{{ timeAgo(a.submitted_at!) }}</span>
            </RouterLink>
          </li>
        </ul>
      </section>

      <div class="wy9WBa_listHead">
        <div class="wy9WBa_listTitleRow">
          <h2 class="wy9WBa_listTitle">Chọn đề thi</h2>
          <span class="wy9WBa_listCount">{{ doneCount }}/{{ tests.length }} đề đã làm</span>
        </div>
        <RouterLink class="wy9WBa_library" to="/de-thi/kho"><span>Kho đề</span> <TmIcon :d="I.arrowRight" :size="14" /></RouterLink>
      </div>

      <div class="wy9WBa_filterPanel">
        <div class="wy9WBa_scopes" role="group" aria-label="Lọc theo bộ đề">
          <button v-for="s in scopes" :key="s.key" type="button" class="wy9WBa_scope" :aria-pressed="scope === s.key" @click="scope = s.key">
            <span>{{ s.label }}</span><span class="wy9WBa_scopeCount">{{ s.count }}</span>
          </button>
        </div>
        <div class="wy9WBa_subFilters">
          <div class="wy9WBa_searchWrap">
            <TmIcon class="wy9WBa_searchIcon" :d="I.search" :size="16" />
            <input v-model="search" type="search" class="wy9WBa_searchInput" placeholder="Tìm theo số đề, tên…" aria-label="Tìm đề" />
          </div>
          <select v-model="status" class="wy9WBa_statusGroup" aria-label="Lọc theo trạng thái">
            <option value="">Trạng thái</option>
            <option value="new">Chưa làm</option>
            <option value="doing">Đang làm</option>
            <option value="done">Đã làm</option>
          </select>
        </div>
      </div>

      <div v-if="!groups.length" class="_4cx38G_emptyBox">
        <p>Không có đề nào khớp bộ lọc.</p>
        <button type="button" class="_4cx38G_clearBtn" @click="scope = 'all'; status = ''; search = ''">Xoá bộ lọc</button>
      </div>
      <section v-for="g in groups" :key="g.key" class="wy9WBa_year">
        <h3 class="wy9WBa_yearHead">{{ g.label }} <span>{{ g.total }} đề</span></h3>
        <ul class="wy9WBa_grid">
          <li v-for="t in g.items" :key="t.id" class="wy9WBa_tileWrap" :data-kind="KIND[stateOf(t)]">
            <RouterLink class="wy9WBa_tileMain" :to="t.in_progress ? `/thi/${t.slug}` : `/de-thi/${t.slug}`">
              <div class="wy9WBa_tileTop">
                <span class="wy9WBa_tileNum"><TmIcon v-if="stateOf(t) === 'done'" :d="I.check" :size="20" /><template v-else>{{ tileNum(t) }}</template></span>
                <span class="wy9WBa_tileBody">
                  <span class="wy9WBa_tileName"><span class="wy9WBa_tileTitle">{{ t.title }}</span></span>
                  <span class="wy9WBa_tileMeta">{{ t.questions_count }} câu<span class="wy9WBa_tileLength"> · {{ t.duration_minutes }}p</span></span>
                  <span class="wy9WBa_tileStatus">
                    <span class="GLHxua_chip" :class="CHIP[stateOf(t)]">{{ STATE_LABEL[stateOf(t)] }}</span>
                    <span v-if="t.attempts_count" class="wy9WBa_tileScore">{{ t.best_score ? `Cao nhất ${t.best_score} · ` : '' }}{{ t.attempts_count }} lần</span>
                  </span>
                </span>
              </div>
              <span class="wy9WBa_tileGo">{{ GO_LABEL[stateOf(t)] }} <TmIcon :d="I.arrowRight" :size="14" /></span>
            </RouterLink>
          </li>
        </ul>
      </section>

      <nav v-if="filtered.length > PAGE_SIZE" class="eF7rIG_bar" aria-label="Phân trang">
        <p class="eF7rIG_summary">Hiển thị <b>{{ from + 1 }}–{{ Math.min(from + PAGE_SIZE, filtered.length) }}</b> / {{ filtered.length }} đề</p>
        <div class="eF7rIG_controls">
          <button type="button" class="eF7rIG_stepBtn" :disabled="page === 1" @click="page--"><TmIcon :d="I.chevronLeft" :size="16" /><span class="eF7rIG_stepLabel">Trước</span></button>
          <ol class="eF7rIG_pages">
            <li v-for="(n, i) in pageList" :key="`${n}-${i}`" :class="{ eF7rIG_ellipsis: !n }">
              <template v-if="!n">…</template>
              <button v-else type="button" class="eF7rIG_pageBtn" :aria-current="n === page ? 'page' : undefined" @click="page = n">{{ n }}</button>
            </li>
          </ol>
          <button type="button" class="eF7rIG_stepBtn" :disabled="page === pageCount" @click="page++"><span class="eF7rIG_stepLabel">Sau</span><TmIcon :d="I.chevronRight" :size="16" /></button>
        </div>
      </nav>
    </section>
  </div>
</template>

<style scoped>
/* CSS gốc chia 4 cột vì có thêm ô "Thi thử hằng tháng"; ở đây còn 3 ô nên chia 3 cho khít */
@media (min-width: 1024px) {
  .wy9WBa_modes {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
</style>
