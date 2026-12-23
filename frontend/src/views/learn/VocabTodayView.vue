<script setup lang="ts">
import TourButton from '@/components/tour/TourButton.vue'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '@/api/client'
import type { Stats, Topic } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'
import VocabModes from './VocabModes.vue'

/**
 * Tab Từ vựng (tổng quan): phiên học hôm nay + mục tiêu + kho từ.
 * Markup wiCtla_* chép từ trang /study gốc; số liệu lấy từ API /words/session và /me/stats.
 */
const auth = useAuthStore()
const router = useRouter()
const SIZES = [5, 10, 15, 20]
const size = ref(Number(localStorage.getItem('vocab_session_size')) || 10)
const sizeOpen = ref(false)
const meta = ref({ review: 0, new: 10 })
const stats = ref<Stats | null>(null)
const topics = ref<Topic[]>([])
const topic = ref<string>(localStorage.getItem('vocab_topic') ?? '')
const scopeOpen = ref(false)

async function loadSession() {
  const { data } = await api.get('/words/session', { params: { limit: size.value, topic: topic.value || undefined } })
  meta.value = data.meta
}
onMounted(async () => {
  topics.value = (await api.get('/topics')).data.data
  await loadSession()
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
})
function setSize(n: number) {
  size.value = n
  localStorage.setItem('vocab_session_size', String(n))
  sizeOpen.value = false
  loadSession()
}
function setTopic(slug: string) {
  topic.value = slug
  localStorage.setItem('vocab_topic', slug)
  scopeOpen.value = false
  loadSession()
}
const topicName = computed(() => topics.value.find((t) => t.slug === topic.value)?.name ?? 'Tất cả chủ đề')

const total = computed(() => stats.value?.words_total ?? topics.value.reduce((s, t) => s + (t.words_count ?? 0), 0))
const known = computed(() => stats.value?.words_known ?? 0)
const learning = computed(() => stats.value?.words_learning ?? 0)
const fresh = computed(() => Math.max(0, total.value - known.value - learning.value))
const knownPct = computed(() => (total.value ? Math.round((100 * known.value) / total.value) : 0))

// Mục tiêu hôm nay: ôn đủ số từ của phiên (ôn lại + từ mới)
const reviewedToday = computed(() => stats.value?.today.words_reviewed ?? 0)
const goal = computed(() => meta.value.review + meta.value.new)
const reviewDone = computed(() => Math.min(meta.value.review, reviewedToday.value))
const newDone = computed(() => Math.min(meta.value.new, Math.max(0, reviewedToday.value - meta.value.review)))
const CIRC = 2 * Math.PI * 33.5
const ringDash = computed(() => `${goal.value ? (CIRC * Math.min(reviewedToday.value, goal.value)) / goal.value : 0} ${CIRC}`)

const tools = [
  { title: 'Bắn từ vựng', text: 'Gõ từ tiếng Anh trước khi thẻ rơi chạm đáy', to: '/hoc/ban-tu', icon: I.sparkles, tone: 'warning' },
  { title: 'Quiz & Nước rút 60s', text: 'Chọn nghĩa đúng, đua với đồng hồ', to: '/hoc/quiz', icon: I.help, tone: 'primary' },
  { title: 'Tra từ', text: 'Tìm theo từ hoặc nghĩa, lọc theo chủ đề', to: '/hoc/tra-tu', icon: I.book, tone: 'success' },
  { title: 'Bản đồ 25 chủ đề', text: 'Chọn chủ đề yếu để ôn', to: '/tu-vung', icon: I.map, tone: 'success' },
]
</script>

<template>
  <LearnTabs />
  <VocabModes title="Từ vựng hôm nay">
    <div class="wiCtla_overview animate-fade-in">
      <div class="wiCtla_overviewGrid">
        <div class="wiCtla_learningColumn">
          <section class="wiCtla_hero" aria-labelledby="study-hero-title">
            <span class="T0HsBW_art" style="background-image: url('/journey/hoi-an.svg')" />
            <TourButton tour="vocab" class="_8aEwW_tourButton" />
            <div class="wiCtla_heroMain">
              <span class="T0HsBW_place"><TmIcon :d="I.map" :size="14" /> Phố cổ Hội An</span>
              <h2 id="study-hero-title" class="wiCtla_heroTitle">
                <span class="wiCtla_heroCount">{{ goal }} từ</span> <span>cho phiên học này</span>
              </h2>
              <p class="wiCtla_heroMeta wiCtla_heroMetaRow"><TmIcon :d="I.clock" :size="14" /><span>~{{ Math.max(5, Math.round(goal * 1.5)) }} phút</span></p>
            </div>
            <div class="wiCtla_stub">
              <dl class="wiCtla_heroStats">
                <div class="wiCtla_heroStat" data-kind="review"><dt>Cần ôn</dt><dd>{{ meta.review }}</dd></div>
                <div class="wiCtla_heroStat" data-kind="new"><dt>Từ mới</dt><dd>{{ meta.new }}</dd></div>
              </dl>
              <div class="wiCtla_heroActions">
                <button type="button" class="wiCtla_cta" @click="router.push({ path: '/hoc/flashcard', query: { size, topic: topic || undefined } })">
                  <span class="wiCtla_ctaInfo"><span class="wiCtla_ctaTitle">Bắt đầu học</span></span>
                  <span class="wiCtla_ctaArrow"><TmIcon :d="I.arrowRight" :size="18" /></span>
                </button>
              </div>
            </div>
          </section>

          <RouterLink class="GoTIAa_travelLink" to="/luyen-tap">
            <span class="GoTIAa_travelPicture" />
            <span><strong>Hành trình Việt Nam</strong><small>Luyện 7 Part, sưu tầm 7 con tem bưu thiếp</small></span>
            <TmIcon :d="I.arrowRight" />
          </RouterLink>

          <div class="wiCtla_sessionSettings">
            <div class="wiCtla_sizeControl">
              <button type="button" class="wiCtla_sizeToggle" :aria-expanded="sizeOpen" @click="sizeOpen = !sizeOpen">Số từ mỗi phiên: {{ size }} · <u>Đổi</u></button>
              <div v-if="sizeOpen" class="wiCtla_sizePicker">
                <button v-for="n in SIZES" :key="n" type="button" :aria-pressed="n === size" @click="setSize(n)">{{ n }}</button>
              </div>
            </div>
            <section class="wiCtla_scope" aria-label="Phạm vi học">
              <div class="wiCtla_scopeBar">
                <button type="button" class="wiCtla_scopeToggle" :aria-expanded="scopeOpen" @click="scopeOpen = !scopeOpen">
                  <TmIcon :d="I.sliders" />
                  <span class="wiCtla_scopeLabel">Phạm vi</span>
                  <span class="wiCtla_scopeValue">{{ topicName }}</span>
                  <TmIcon :d="I.chevronDown" class="wiCtla_scopeChevron" />
                </button>
              </div>
              <div v-if="scopeOpen" class="wiCtla_scopePanel">
                <select class="wiCtla_topicSelect" :value="topic" @change="setTopic(($event.target as HTMLSelectElement).value)">
                  <option value="">Tất cả chủ đề</option>
                  <option v-for="t in topics" :key="t.slug" :value="t.slug">{{ t.name }} ({{ t.words_count }} từ)</option>
                </select>
              </div>
            </section>
          </div>

          <div class="wiCtla_sessionSupport">
            <span v-if="stats?.streak" class="wiCtla_streak"><TmIcon :d="I.flame" /> {{ stats.streak }} ngày liên tiếp<TmIcon :d="I.check" :size="15" :sw="2.5" /></span>
          </div>
        </div>

        <aside class="wiCtla_panels" aria-label="Tiến độ từ vựng">
          <section class="wiCtla_panel" aria-labelledby="study-goal-title">
            <h3 id="study-goal-title" class="wiCtla_panelTitle">Mục tiêu hôm nay</h3>
            <div class="wiCtla_goalBody">
              <div class="wiCtla_ring" role="img" :aria-label="`Mục tiêu hôm nay: ${reviewedToday}/${goal} thẻ`">
                <svg width="76" height="76" viewBox="0 0 76 76" aria-hidden="true">
                  <circle class="wiCtla_ringTrack" cx="38" cy="38" r="33.5" stroke-width="9" />
                  <circle class="wiCtla_ringFill" cx="38" cy="38" r="33.5" stroke-width="9" :stroke-dasharray="ringDash" transform="rotate(-90 38 38)" />
                </svg>
                <div class="wiCtla_ringCenter"><strong>{{ Math.min(reviewedToday, goal) }}<small>/{{ goal }}</small></strong></div>
              </div>
              <ul class="wiCtla_goalList">
                <li>
                  <div class="wiCtla_goalRow"><span>Ôn tập</span><b>{{ reviewDone }}/{{ meta.review }}</b></div>
                  <div class="wiCtla_meter"><i :style="{ width: `${meta.review ? (100 * reviewDone) / meta.review : 0}%` }" /></div>
                </li>
                <li>
                  <div class="wiCtla_goalRow"><span>Từ mới</span><b>{{ newDone }}/{{ meta.new }}</b></div>
                  <div class="wiCtla_meter" data-kind="new"><i :style="{ width: `${meta.new ? (100 * newDone) / meta.new : 0}%` }" /></div>
                </li>
              </ul>
            </div>
          </section>
          <section class="wiCtla_panel" aria-labelledby="study-stock-title">
            <h3 id="study-stock-title" class="wiCtla_panelTitle">Kho từ của bạn<span class="wiCtla_panelNote">{{ total }} từ</span></h3>
            <div class="wiCtla_stockHead"><strong>{{ knownPct }}%</strong><span>đã thuộc chắc</span></div>
            <div class="wiCtla_stockBar" role="img">
              <i v-if="known" data-status="mastered" :style="{ flexGrow: known }" />
              <i v-if="learning" data-status="learning" :style="{ flexGrow: learning }" />
              <i v-if="fresh" data-status="new" :style="{ flexGrow: fresh }" />
            </div>
            <ul class="wiCtla_stockLegend">
              <li data-status="mastered"><i /> Đã thuộc <b>{{ known }}</b></li>
              <li data-status="learning"><i /> Đang học <b>{{ learning }}</b></li>
              <li data-status="new"><i /> Chưa học <b>{{ fresh }}</b></li>
            </ul>
          </section>
        </aside>
      </div>

      <details class="wiCtla_more" open>
        <summary class="wiCtla_moreTitle">
          <span class="wiCtla_moreTitleLead"><TmIcon :d="I.chevronRight" /><span>Luyện thêm</span></span>
          <span class="wiCtla_moreSummaryMeta">Bắn từ · Quiz · Tra từ · Chủ đề</span>
        </summary>
        <div class="wiCtla_moreGroups">
          <section class="wiCtla_toolGroup">
            <h3 class="wiCtla_toolGroupTitle">Luyện ghi nhớ</h3>
            <div class="wiCtla_moreGrid">
              <RouterLink v-for="t in tools" :key="t.to" class="wiCtla_moreTile" :to="t.to">
                <span class="wiCtla_moreIcon" :data-tone="t.tone"><TmIcon :d="t.icon" /></span>
                <span class="wiCtla_moreText"><strong>{{ t.title }}</strong><small>{{ t.text }}</small></span>
                <TmIcon :d="I.arrowRight" />
              </RouterLink>
            </div>
          </section>
        </div>
      </details>
    </div>
  </VocabModes>
</template>
