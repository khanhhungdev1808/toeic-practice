<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Test } from '@/api/types'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useAsync } from '@/composables/useAsync'
import { partInfo } from '@/lib/places'
import { I } from '@/lib/tmIcons'

/**
 * Kho đề (markup gốc _4cx38G_*). Hai cách xem:
 * - "Bộ đề": gom đề theo nguồn (suy ra từ slug), mỗi bộ có tiến độ và nút "Làm đề tiếp".
 * - "Tất cả đề": lọc theo bộ / trạng thái / tìm kiếm, mỗi đề có "Làm full đề" và nút P1–P7 luyện riêng 1 Part.
 */
const tests = ref<Test[]>([])
const tab = ref<'sets' | 'all'>('sets')
const source = ref('all')
const search = ref('')
const status = ref<'all' | 'new' | 'doing' | 'done'>('all')

const { loading, error, run } = useAsync(async () => {
  tests.value = (await api.get('/tests')).data.data
})
onMounted(run)

/** Nguồn đề suy ra từ slug: tm-... (TOEICMaster), ets-... (ETS), còn lại là đề luyện tự soạn */
const SOURCES = [
  { key: 'tm', label: 'Đề full TOEICMaster', tagline: 'Đề đủ 200 câu, 7 Part, chấm thang 990 như thi thật', test: (s: string) => s.startsWith('tm-') },
  { key: 'ets', label: 'ETS mẫu', tagline: 'Đề mẫu miễn phí của ETS, làm để quen cấu trúc đề', test: (s: string) => s.startsWith('ets') },
  { key: 'own', label: 'Đề luyện theo Part', tagline: 'Đề ngắn 15–20 phút, luyện riêng một Part', test: (s: string) => !s.startsWith('tm-') && !s.startsWith('ets') },
]
const sourceOf = (t: Test) => SOURCES.find((s) => s.test(t.slug))!
const state = (t: Test) => (t.in_progress ? 'doing' : t.attempts_count ? 'done' : 'new')
const STATE_LABEL = { new: 'Chưa làm', doing: 'Đang làm', done: 'Đã làm' }
const plain = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase()

const doneCount = computed(() => tests.value.filter((t) => t.attempts_count).length)
/** Đề nên làm tiếp: đang làm dở, nếu không thì đề chưa làm đầu tiên */
const nextOf = (list: Test[]) => list.find((t) => t.in_progress) ?? list.find((t) => !t.attempts_count) ?? list[0]
const sets = computed(() =>
  SOURCES.map((s) => {
    const items = tests.value.filter((t) => s.test(t.slug))
    return { ...s, items, done: items.filter((t) => t.attempts_count).length, next: nextOf(items) }
  }).filter((s) => s.items.length),
)
const nextUp = computed(() => {
  const full = tests.value.filter((t) => (t.questions_count ?? 0) >= 200)
  return nextOf(full.length ? full : tests.value)
})

const bySource = computed(() => tests.value.filter((t) => source.value === 'all' || sourceOf(t).key === source.value))
const filtered = computed(() => bySource.value.filter((t) => (status.value === 'all' || state(t) === status.value) && (!search.value || plain(t.title).includes(plain(search.value)))))
const groups = computed(() => SOURCES.map((s) => ({ ...s, items: filtered.value.filter((t) => sourceOf(t).key === s.key) })).filter((g) => g.items.length))
const countState = (st: string) => bySource.value.filter((t) => st === 'all' || state(t) === st).length

/** Nút P1–P7: chia nhóm Nghe / Đọc, độ rộng nhóm theo số Part có trong đề */
const partGroups = (t: Test) => {
  const ps = Object.keys(t.parts ?? {}).map(Number).sort()
  return [
    { label: 'Nghe', parts: ps.filter((p) => p <= 4) },
    { label: 'Đọc', parts: ps.filter((p) => p >= 5) },
  ].filter((g) => g.parts.length)
}
const goLink = (t: Test) => (t.in_progress ? `/thi/${t.slug}` : `/de-thi/${t.slug}`)
</script>

<template>
  <div class="_4cx38G_container">
    <RouterLink class="_4cx38G_back" to="/luyen-tap"><TmIcon :d="I.arrowLeft" /> Quay lại</RouterLink>

    <div class="zbRorW_postcard" data-scene="khue-van">
      <div class="zbRorW_cover">
        <div class="zbRorW_copy">
          <header class="_4cx38G_head">
            <h1 class="_4cx38G_title">Kho đề</h1>
            <span class="_4cx38G_progress">
              <span class="_4cx38G_progressBar" aria-hidden="true"><i :style="{ width: `${tests.length ? (100 * doneCount) / tests.length : 0}%` }" /></span>
              <span class="_4cx38G_progressText">{{ doneCount }}/{{ tests.length }} đề đã làm</span>
            </span>
          </header>
        </div>
        <RouterLink class="zbRorW_view" to="/try" aria-label="Thử 5 câu Part 5">
          <span class="zbRorW_landscape" style="background-image: url('/journey/khue-van.svg')" />
          <span class="zbRorW_location"><TmIcon :d="I.mapPin" :size="14" /> Khuê Văn Các</span>
          <span class="zbRorW_postage" aria-hidden="true"><LogoMark :size="40" /></span>
          <span class="zbRorW_open">Thử 5 câu <TmIcon :d="I.chevronRight" /></span>
        </RouterLink>
      </div>
    </div>

    <div class="_4cx38G_tabs" role="tablist" aria-label="Cách xem đề">
      <button type="button" role="tab" :aria-selected="tab === 'sets'" class="_4cx38G_tab" :class="{ _4cx38G_tabActive: tab === 'sets' }" @click="tab = 'sets'">Bộ đề</button>
      <button type="button" role="tab" :aria-selected="tab === 'all'" class="_4cx38G_tab" :class="{ _4cx38G_tabActive: tab === 'all' }" @click="tab = 'all'">Tất cả đề</button>
    </div>

    <p v-if="error" class="_4cx38G_empty">Không tải được danh sách đề: {{ error }}</p>
    <p v-else-if="loading && !tests.length" class="_4cx38G_empty">Đang tải đề...</p>

    <!-- ===== Bộ đề ===== -->
    <section v-else-if="tab === 'sets'" aria-label="Bộ đề">
      <ul class="_4cx38G_list">
        <li v-for="(s, i) in sets" :key="s.key" class="_4cx38G_setCard" :class="{ _4cx38G_setFeatured: i === 0, _4cx38G_setDone: s.done === s.items.length }">
          <button type="button" class="_4cx38G_setLink" style="text-align: left" @click="tab = 'all'; source = s.key">
            <span class="_4cx38G_setName">{{ s.label }}</span>
            <span class="_4cx38G_setTagline">{{ s.items.length }} đề · {{ s.tagline }}</span>
            <span class="_4cx38G_progress">
              <span class="_4cx38G_progressBar" aria-hidden="true"><i :style="{ width: `${(100 * s.done) / s.items.length}%` }" /></span>
              <span class="_4cx38G_progressText">{{ s.done }}/{{ s.items.length }} đề</span>
            </span>
          </button>
          <RouterLink v-if="s.next" class="_4cx38G_primaryBtn" :to="goLink(s.next)">
            {{ s.next.in_progress ? 'Làm tiếp đề dở' : 'Làm đề tiếp' }}: {{ s.next.title }} <TmIcon :d="I.arrowRight" />
          </RouterLink>
        </li>
      </ul>
      <p class="_4cx38G_hint">Muốn luyện riêng một Part của một đề? Mở tab <b>Tất cả đề</b> rồi bấm <b>P1–P7</b> ở đề đó.</p>
      <p class="_4cx38G_disclaimer">Đề chỉ dùng để luyện tập cá nhân. Điểm quy đổi thang 990 là ước lượng, không thay cho kết quả thi thật.</p>
    </section>

    <!-- ===== Tất cả đề ===== -->
    <section v-else aria-label="Tất cả đề" class="_4cx38G_yearView">
      <section v-if="nextUp" class="_4cx38G_nextUp" aria-label="Đề nên làm tiếp">
        <span class="_4cx38G_nextLabel">{{ nextUp.in_progress ? 'Đang làm dở' : 'Làm tiếp' }} · {{ sourceOf(nextUp).label }}</span>
        <span class="_4cx38G_nextName">{{ nextUp.title }}</span>
        <div class="_4cx38G_nextActions">
          <RouterLink class="_4cx38G_primaryBtn _4cx38G_bigBtn" :to="goLink(nextUp)">{{ nextUp.in_progress ? 'Vào làm tiếp' : 'Làm đề ngay' }} <TmIcon :d="I.arrowRight" /></RouterLink>
        </div>
      </section>

      <div class="_4cx38G_filterBar">
        <div class="_4cx38G_filters" role="group" aria-label="Lọc theo bộ đề">
          <button type="button" class="_4cx38G_filter" :class="{ _4cx38G_filterActive: source === 'all' }" :aria-pressed="source === 'all'" @click="source = 'all'">Tất cả bộ <span class="_4cx38G_filterCount">{{ tests.length }}</span></button>
          <button v-for="s in sets" :key="s.key" type="button" class="_4cx38G_filter" :class="{ _4cx38G_filterActive: source === s.key }" :aria-pressed="source === s.key" @click="source = s.key">
            {{ s.label }} <span class="_4cx38G_filterCount">{{ s.items.length }}</span>
          </button>
        </div>
        <div class="_4cx38G_subBar">
          <div class="_4cx38G_searchWrap">
            <TmIcon class="_4cx38G_searchIcon" :d="I.search" />
            <input v-model="search" placeholder="Tìm số đề hoặc tên..." aria-label="Tìm đề trong kho đề" class="_4cx38G_searchInput" type="search" />
          </div>
          <div class="_4cx38G_filters" role="group" aria-label="Lọc theo trạng thái">
            <button v-for="st in (['all', 'new', 'doing', 'done'] as const)" :key="st" type="button" class="_4cx38G_filter" :class="{ _4cx38G_filterActive: status === st }" :aria-pressed="status === st" @click="status = st">
              {{ st === 'all' ? 'Tất cả' : STATE_LABEL[st] }} <span class="_4cx38G_filterCount">{{ countState(st) }}</span>
            </button>
          </div>
        </div>
      </div>
      <p class="_4cx38G_partHint">Mỗi đề: <b>Làm full đề</b> có đồng hồ và chấm điểm, hoặc bấm <b>P1–P7</b> để luyện riêng 1 Part (chấm từng câu, không tính giờ).</p>

      <div v-if="!groups.length" class="_4cx38G_emptyBox">
        <p>Không có đề nào khớp bộ lọc.</p>
        <button type="button" class="_4cx38G_clearBtn" @click="source = 'all'; status = 'all'; search = ''">Xoá bộ lọc</button>
      </div>
      <section v-for="g in groups" :key="g.key" class="_4cx38G_year" :aria-labelledby="`year-h-${g.key}`">
        <h2 :id="`year-h-${g.key}`" class="_4cx38G_yearHead">
          <span class="_4cx38G_yearLabel">{{ g.label }}</span>
          <span class="_4cx38G_yearCount">{{ g.items.length }} đề · {{ g.items.filter((t) => t.attempts_count).length }} đã làm</span>
        </h2>
        <ul class="_4cx38G_list _4cx38G_grid">
          <li v-for="t in g.items" :key="t.id" class="_4cx38G_card">
            <div class="_4cx38G_cardBody">
              <div class="_4cx38G_cardTop">
                <span class="_4cx38G_cardName">{{ t.title }}</span>
                <span class="GLHxua_chip">{{ STATE_LABEL[state(t)] }}{{ t.best_score ? ` · ${t.best_score}` : '' }}</span>
              </div>
              <span class="_4cx38G_cardMeta">{{ t.questions_count }} câu · {{ t.duration_minutes }} phút</span>
              <div class="_4cx38G_cardActions">
                <RouterLink class="_4cx38G_softBtn _4cx38G_cardGo" :to="goLink(t)">{{ t.in_progress ? 'Làm tiếp' : (t.questions_count ?? 0) >= 200 ? 'Làm full đề' : 'Làm đề' }}</RouterLink>
              </div>
              <div v-if="partGroups(t).length" class="orxUwW_wrap" role="group" aria-label="Luyện riêng từng Part">
                <div class="orxUwW_groups">
                  <div v-for="pg in partGroups(t)" :key="pg.label" class="orxUwW_group" :style="{ flexGrow: pg.parts.length }">
                    <span class="orxUwW_groupLabel">{{ pg.label }}</span>
                    <div class="orxUwW_chips">
                      <RouterLink
                        v-for="p in pg.parts" :key="p" class="orxUwW_chip" :title="`Part ${p}: ${partInfo(p).name} (${t.parts![p]} câu)`"
                        :to="{ path: `/luyen-tap/part/${p}`, query: { test: t.slug } }"
                      ><small aria-hidden="true">P</small>{{ p }}</RouterLink>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </li>
        </ul>
      </section>
    </section>
  </div>
</template>
