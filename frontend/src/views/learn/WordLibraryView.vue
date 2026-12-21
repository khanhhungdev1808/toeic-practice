<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api/client'
import type { Paginated, Stats, Topic, Word } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'
import { speak } from '@/lib/words'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'
import VocabModes from './VocabModes.vue'

/**
 * Thư viện từ vựng (markup YV-h1W_* chép từ tab "Tra từ" gốc).
 * Tìm theo từ/nghĩa, lọc theo chủ đề, band, mức độ thuộc; tải thêm theo trang.
 * Mức thuộc theo 5 hộp Leitner như bản gốc: backend lưu hộp (1-5) và hạn ôn của từng từ
 * (xem LeitnerService), thanh màu 5 vạch hiển thị đúng hộp hiện tại.
 */
const auth = useAuthStore()
const topics = ref<Topic[]>([])
const stats = ref<Stats | null>(null)
const search = ref('')
const searchIn = ref<'both' | 'en' | 'vi'>('both')
// /tu-vung/:slug chuyển về đây kèm ?topic=slug để mở sẵn chủ đề đó
const topic = ref((useRoute().query.topic as string) || '')
const band = ref('')
const status = ref('')
const showFilter = ref(false)
const showShelf = ref(false)
const words = ref<Word[]>([])
const total = ref(0)
const page = ref(1)
const lastPage = ref(1)
const open = ref<number | null>(null)
const PER_PAGE = 24

async function load(reset = true) {
  if (reset) page.value = 1
  const { data } = await api.get<Paginated<Word>>('/words', {
    params: { search: search.value || undefined, topic: topic.value || undefined, band: band.value || undefined, status: status.value || undefined, page: page.value, per_page: PER_PAGE },
  })
  // API tìm cả từ và nghĩa; lọc "Tiếng Anh"/"Tiếng Việt" làm thêm ở phía trình duyệt
  const q = search.value.trim().toLowerCase()
  const rows = data.data.filter((w) => !q || searchIn.value === 'both' || (searchIn.value === 'en' ? w.word.toLowerCase().includes(q) : w.meaning.toLowerCase().includes(q)))
  words.value = reset ? rows : [...words.value, ...rows]
  total.value = data.meta.total
  lastPage.value = data.meta.last_page
}

onMounted(async () => {
  topics.value = (await api.get('/topics')).data.data
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
  load()
})
watch([topic, band, status, searchIn], () => load())
let debounce: number | undefined
watch(search, () => { clearTimeout(debounce); debounce = window.setTimeout(() => load(), 300) })

function more() { page.value++; load(false) }

// Chip chủ đề nhanh: lấy chữ đầu tên chủ đề cho gọn như bản gốc ("Hợp đồng", "Tài chính"...)
const quick = computed(() => topics.value.slice(0, 8).map((t) => ({ slug: t.slug, label: t.name.split(/[&,(]/)[0]!.trim().split(' ').slice(0, 2).join(' ') })))
const filterCount = computed(() => [band.value, status.value, topic.value, searchIn.value !== 'both'].filter(Boolean).length)

// Mức thuộc = hộp Leitner thật từ API (1-5); dữ liệu thiếu hộp thì quy từ trạng thái
const level = (w: Word) => w.box ?? (w.status === 'known' ? 5 : w.status === 'learning' ? 1 : 0)
const levelColor = (w: Word) => (level(w) ? `var(--box-${level(w)})` : 'var(--border-focus)')
const statusText = (w: Word) => (w.status === 'known' ? 'Đã thuộc' : w.status === 'learning' ? `Hộp ${w.box ?? 1}/5` : 'Chưa học')
/** Tô đậm phần khớp với từ khoá tìm kiếm */
function parts(text: string) {
  const q = search.value.trim()
  if (!q) return [{ t: text, hit: false }]
  const i = text.toLowerCase().indexOf(q.toLowerCase())
  if (i < 0) return [{ t: text, hit: false }]
  return [{ t: text.slice(0, i), hit: false }, { t: text.slice(i, i + q.length), hit: true }, { t: text.slice(i + q.length), hit: false }]
}

const wordsTotal = computed(() => stats.value?.words_total ?? topics.value.reduce((s, t) => s + (t.words_count ?? 0), 0))
const learned = computed(() => (stats.value?.words_known ?? 0) + (stats.value?.words_learning ?? 0))
const overview = computed(() => [
  { label: 'Chưa học', n: wordsTotal.value - learned.value, color: 'var(--border-focus)' },
  { label: 'Đang học', n: stats.value?.words_learning ?? 0, color: 'var(--box-2)' },
  { label: 'Đã thuộc', n: stats.value?.words_known ?? 0, color: 'var(--box-5)' },
])
</script>

<template>
  <LearnTabs />
  <VocabModes>
    <header class="YV-h1W_header">
      <span class="YV-h1W_eyebrow">Ga Đà Lạt · Lâm Đồng</span>
      <h1 class="YV-h1W_title">Thư viện từ vựng</h1>
      <p>Tra từ Anh – Việt · {{ topics.length }} chủ đề TOEIC</p>
    </header>
    <div class="YV-h1W_container">
      <section class="YV-h1W_toolbar" aria-label="Tìm và lọc từ vựng">
        <div class="YV-h1W_searchRow">
          <div class="YV-h1W_searchBar">
            <TmIcon :d="I.search" :size="18" class="YV-h1W_searchSvg" />
            <input v-model="search" autocomplete="off" spellcheck="false" placeholder="Nhập từ hoặc nghĩa…" aria-label="Tra cứu từ vựng song ngữ Anh - Việt" class="YV-h1W_searchInput" type="text" />
            <button v-if="search" type="button" class="YV-h1W_clearSearchBtn" aria-label="Xoá từ khoá" @click="search = ''"><TmIcon :d="I.x" :size="16" /></button>
          </div>
          <button type="button" class="YV-h1W_filterToggle" :class="{ 'YV-h1W_filterActive': showFilter }" :aria-expanded="showFilter" aria-controls="vocab-filter-panel" @click="showFilter = !showFilter">
            <TmIcon :d="I.sliders" :size="18" />
            <span>Bộ lọc</span>
            <span v-if="filterCount" class="YV-h1W_filterCount">{{ filterCount }}</span>
            <TmIcon :d="I.chevronDown" class="YV-h1W_filterChevron" :class="{ 'YV-h1W_filterChevronOpen': showFilter }" />
          </button>
        </div>
        <div class="YV-h1W_quickRow" role="group" aria-label="Gợi ý nhanh theo chủ đề">
          <button v-for="q in quick" :key="q.slug" type="button" class="YV-h1W_quickChip" :class="{ 'YV-h1W_activeQuickChip': topic === q.slug }" :aria-pressed="topic === q.slug" @click="topic = topic === q.slug ? '' : q.slug">{{ q.label }}</button>
        </div>
        <div v-if="showFilter" id="vocab-filter-panel" class="YV-h1W_filterPanel animate-slide-up">
          <div class="YV-h1W_filterGroup">
            <span id="vf-mode" class="YV-h1W_filterLabel">Tìm theo</span>
            <div class="YV-h1W_segmented" role="group" aria-labelledby="vf-mode">
              <button v-for="m in [{ v: 'both', t: 'Song ngữ' }, { v: 'en', t: 'Tiếng Anh' }, { v: 'vi', t: 'Tiếng Việt' }] as const" :key="m.v" type="button" class="YV-h1W_segment" :class="{ 'YV-h1W_activeSegment': searchIn === m.v }" :aria-pressed="searchIn === m.v" @click="searchIn = m.v">{{ m.t }}</button>
            </div>
          </div>
          <div class="YV-h1W_filterGroup">
            <span id="vf-band" class="YV-h1W_filterLabel">Band mục tiêu</span>
            <div class="YV-h1W_chips" role="group" aria-labelledby="vf-band">
              <button v-for="b in ['', '450', '650', '800']" :key="b" type="button" class="YV-h1W_chip" :class="{ 'YV-h1W_activeChip': band === b }" :aria-pressed="band === b" @click="band = b">{{ b ? `Band ${b}+` : 'Tất cả Band' }}</button>
            </div>
          </div>
          <div class="YV-h1W_filterGroup">
            <span id="vf-level" class="YV-h1W_filterLabel">Mức độ thuộc</span>
            <div class="YV-h1W_chips" role="group" aria-labelledby="vf-level">
              <button v-for="s in [{ v: '', t: 'Tất cả', c: '' }, { v: 'new', t: 'Chưa học', c: 'var(--border-focus)' }, { v: 'learning', t: 'Đang học', c: 'var(--box-2)' }, { v: 'known', t: 'Đã thuộc', c: 'var(--box-5)' }]" :key="s.v"
                type="button" class="YV-h1W_chip" :class="{ 'YV-h1W_activeChip': status === s.v }" :aria-pressed="status === s.v" :disabled="!auth.isLoggedIn && !!s.v" @click="status = s.v">
                <i v-if="s.c" class="YV-h1W_chipDot" :style="{ background: s.c }" />{{ s.t }}
              </button>
            </div>
          </div>
          <div class="YV-h1W_filterGroup">
            <label class="YV-h1W_filterLabel" for="vf-topic">Chủ đề</label>
            <select id="vf-topic" v-model="topic" class="YV-h1W_select">
              <option value="">Tất cả chủ đề</option>
              <option v-for="t in topics" :key="t.slug" :value="t.slug">{{ t.name }}</option>
            </select>
          </div>
        </div>
      </section>

      <div class="YV-h1W_tools">
        <button type="button" :aria-expanded="showShelf" aria-controls="word-resources" @click="showShelf = !showShelf"><TmIcon :d="I.lesson" /> Bộ từ &amp; tiến độ <TmIcon :d="I.chevronDown" /></button>
        <RouterLink class="YV-h1W_study" to="/hoc/flashcard">Học Flashcards</RouterLink>
      </div>
      <section v-show="showShelf" id="word-resources" class="YV-h1W_shelf">
        <div class="YV-h1W_shelfHead">
          <div>
            <h2>Đã học {{ learned }}/{{ wordsTotal }} từ</h2>
            <div class="YV-h1W_resources">
              <RouterLink to="/tu-vung">Mục lục {{ topics.length }} chủ đề</RouterLink>
              <RouterLink to="/hoc/quiz">Quiz 10 câu</RouterLink>
              <RouterLink to="/hoc/ban-tu">Bắn từ vựng</RouterLink>
            </div>
          </div>
          <div class="YV-h1W_overview" role="group" aria-label="Mức độ thuộc của bạn">
            <div class="YV-h1W_overviewTitle">Mức độ thuộc của bạn</div>
            <div class="YV-h1W_overviewBar" aria-hidden="true"><i v-for="o in overview" :key="o.label" :style="{ flexGrow: o.n, background: o.color }" /></div>
            <ul class="YV-h1W_overviewLegend"><li v-for="o in overview" :key="o.label"><i aria-hidden="true" :style="{ background: o.color }" />{{ o.label }} <b>{{ o.n }}</b></li></ul>
          </div>
        </div>
      </section>

      <div class="YV-h1W_resultBar"><div class="YV-h1W_resultCount" role="status" aria-live="polite"><b>{{ total }}</b> từ</div></div>

      <div v-if="words.length" class="YV-h1W_grid stagger-children">
        <article v-for="w in words" :key="w.id" class="YV-h1W_card" :class="{ 'YV-h1W_cardOpen': open === w.id }" :data-level="level(w)" :style="{ '--lv': levelColor(w) }">
          <button type="button" class="YV-h1W_cardMain" :aria-expanded="open === w.id" @click="open = open === w.id ? null : w.id">
            <span class="YV-h1W_word"><template v-for="(p, i) in parts(w.word)" :key="i"><mark v-if="p.hit" class="YV-h1W_highlight">{{ p.t }}</mark><template v-else>{{ p.t }}</template></template></span>
            <span v-if="w.ipa" class="YV-h1W_ipa">{{ w.ipa }}</span>
            <span class="YV-h1W_vietnamese"><template v-for="(p, i) in parts(w.meaning)" :key="i"><mark v-if="p.hit" class="YV-h1W_highlight">{{ p.t }}</mark><template v-else>{{ p.t }}</template></template></span>
            <span class="YV-h1W_cardMeta">
              <span class="YV-h1W_mastery">
                <span class="YV-h1W_meter" aria-hidden="true"><i v-for="n in 5" :key="n" :class="{ 'YV-h1W_meterOn': n <= level(w) }" /></span>
                <span :class="level(w) ? 'YV-h1W_masteryText' : 'YV-h1W_masteryNone'">{{ statusText(w) }}</span>
              </span>
              <span class="YV-h1W_badges">
                <span v-if="w.band" class="YV-h1W_bandBadge">{{ w.band }}+</span>
                <TmIcon :d="I.chevronDown" />
              </span>
            </span>
          </button>
          <button type="button" class="YV-h1W_audioBtn" :aria-label="`Phát âm ${w.word}`" @click="speak(w.word)"><TmIcon :d="I.volume" /></button>
          <div v-if="open === w.id" class="YV-h1W_expandedContent animate-slide-up">
            <div v-if="w.topic" class="YV-h1W_categoryBadge">{{ w.topic.name }}</div>
            <div class="YV-h1W_expandSection">
              <div class="YV-h1W_expandLabel">Ví dụ</div>
              <p v-if="w.example" class="YV-h1W_example">• {{ w.example }}</p>
              <p v-else class="YV-h1W_exampleNone">Chưa có câu ví dụ.</p>
            </div>
            <div v-if="w.pos" class="YV-h1W_expandSection">
              <div class="YV-h1W_expandLabel">Từ loại</div>
              <div class="YV-h1W_mnemonic"><span>{{ w.pos }}</span></div>
            </div>
          </div>
        </article>
      </div>
      <div v-else class="YV-h1W_emptyStateWrapper"><p>Không tìm thấy từ nào khớp. Thử từ khoá khác hoặc bỏ bớt bộ lọc.</p></div>

      <div v-if="words.length" class="YV-h1W_loadMoreRow">
        <p class="YV-h1W_loadMoreInfo">Đang hiển thị {{ words.length }} / {{ total }} từ</p>
        <div class="YV-h1W_loadMoreBar" aria-hidden="true"><i :style="{ width: `${Math.max(1, (100 * words.length) / Math.max(total, 1))}%` }" /></div>
        <button v-if="page < lastPage" type="button" class="btn-secondary" @click="more">Xem thêm {{ Math.min(PER_PAGE, total - words.length) }} từ (còn {{ total - words.length }})</button>
      </div>
    </div>
  </VocabModes>
</template>
