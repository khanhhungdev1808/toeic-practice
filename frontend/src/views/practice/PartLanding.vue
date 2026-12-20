<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Stats } from '@/api/types'
import LogoMark from '@/components/LogoMark.vue'
import PracticeTabs from '@/components/PracticeTabs.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { catHint, catLabel } from '@/lib/categories'
import { JOURNEY, PARTS, partInfo } from '@/lib/places'
import { STATUS_LABEL, topicStat, topicStatus } from '@/lib/practice'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

/**
 * Trang một Part (markup gốc iO-g2q_partCard): bưu thiếp, "Bài nên luyện trước" và danh sách chuyên đề.
 * Chọn một chuyên đề sẽ mở màn làm bài (PartRun) với ?category=...
 */
const props = defineProps<{ part: number }>()
const auth = useAuthStore()
const info = computed(() => partInfo(props.part))
const cats = ref<{ part: number; category: string | null; total: number }[]>([])
const stats = ref<Stats | null>(null)

onMounted(async () => {
  cats.value = (await api.get('/questions/categories')).data.data
  if (auth.isLoggedIn) stats.value = (await api.get('/me/stats')).data
})

/** Các Part cùng kỹ năng (Nghe 1–4 hoặc Đọc 5–7) để hiện thanh chuyển Part */
const siblings = computed(() => PARTS.filter((p) => p.skill === info.value.skill))
const HINTS: Record<number, string> = { 1: 'Tranh', 2: 'Hỏi đáp', 3: 'Hội thoại', 4: 'Bài nói', 5: 'Điền câu', 6: 'Điền đoạn', 7: 'Đọc hiểu' }

const topics = computed(() =>
  cats.value
    .filter((c) => c.part === props.part && c.category)
    .map((c) => {
      const s = topicStat(stats.value, props.part, c.category)
      return { key: c.category!, total: c.total, status: topicStatus(stats.value, props.part, c.category), done: s?.total ?? 0, correct: s?.correct ?? 0, accuracy: s?.accuracy ?? 0 }
    }),
)
const passed = computed(() => topics.value.filter((t) => t.status === 'passed').length)
const partTotal = computed(() => cats.value.filter((c) => c.part === props.part).reduce((s, c) => s + c.total, 0))

/** Gợi ý: chuyên đề yếu nhất, nếu chưa có thì chuyên đề chưa làm đầu tiên, cuối cùng là chuyên đề đúng ít nhất */
const recommended = computed(() => {
  const list = topics.value
  return list.find((t) => t.status === 'weak') ?? list.find((t) => t.status === 'new') ?? [...list].sort((a, b) => a.accuracy - b.accuracy)[0] ?? null
})
const others = computed(() => topics.value.filter((t) => t !== recommended.value))
/** Dòng phụ: gợi ý của dạng (nếu có) + số câu trong kho */
const meta = (t: { key: string; total: number }) => [catHint(t.key), `${t.total} câu`].filter(Boolean).join(' · ')
const runLink = (category: string) => ({ path: `/luyen-tap/part/${props.part}`, query: { category } })
</script>

<template>
  <PracticeTabs />
  <div class="iO-g2q_container">
    <div class="iO-g2q_panelTop" aria-hidden="true" />
    <nav class="iO-g2q_partNav" aria-label="Chọn Part">
      <div class="iO-g2q_partNavInner">
        <div class="iO-g2q_partNavGroup" :data-section="info.skill">
          <RouterLink v-for="p in siblings" :key="p.part" class="iO-g2q_partNavChip" :aria-current="p.part === part ? 'true' : undefined" :title="`Part ${p.part}: ${p.name}`" :to="`/luyen-tap/part/${p.part}`">
            <span>Part {{ p.part }}</span>
            <span class="iO-g2q_partNavName">{{ p.name }}</span>
            <span class="iO-g2q_tabHint" aria-hidden="true">{{ HINTS[p.part] }}</span>
          </RouterLink>
        </div>
      </div>
    </nav>

    <section class="iO-g2q_panel" :aria-label="`Part ${part}`">
      <article class="iO-g2q_partCard" data-practice-panel="true">
        <div class="zbRorW_postcard">
          <div class="zbRorW_cover">
            <div class="zbRorW_copy">
              <header class="iO-g2q_partHeader">
                <div class="iO-g2q_partHeaderText">
                  <h1 class="iO-g2q_title">Part {{ part }} · {{ info.name }}</h1>
                  <p class="iO-g2q_partDesc">{{ info.desc }}</p>
                  <span v-if="topics.length" class="iO-g2q_partMeterPill">{{ passed }}/{{ topics.length }} chuyên đề đạt mốc</span>
                </div>
              </header>
            </div>
            <RouterLink class="zbRorW_view" :to="{ path: `/luyen-tap/part/${part}`, query: { size: 1 } }" :aria-label="`Thử 1 câu Part ${part}`">
              <span class="zbRorW_landscape" :style="{ backgroundImage: `url(${JOURNEY[part]})` }" />
              <span class="zbRorW_location"><TmIcon :d="I.mapPin" :size="14" /> {{ info.place }}</span>
              <span class="zbRorW_postage" aria-hidden="true"><LogoMark :size="40" /></span>
              <span class="zbRorW_open">Thử 1 câu <TmIcon :d="I.chevronRight" /></span>
            </RouterLink>
          </div>
        </div>

        <section v-if="recommended" class="iO-g2q_recommendedTopic" aria-label="Chuyên đề gợi ý">
          <p class="iO-g2q_recommendedLabel"><TmIcon :d="I.sparkles" :size="16" /> Bài nên luyện trước</p>
          <RouterLink class="iO-g2q_topicRow" :data-status="recommended.status" data-recommended="true" :to="runLink(recommended.key)">
            <span class="iO-g2q_topicMain">
              <span class="iO-g2q_topicName"><span class="sr-only">Bắt đầu: </span>{{ catLabel(recommended.key) }}</span>
              <span class="iO-g2q_topicMeta">{{ meta(recommended) }}</span>
            </span>
            <span class="iO-g2q_partCta" aria-hidden="true">Bắt đầu <TmIcon :d="I.arrowRight" :size="16" /></span>
          </RouterLink>
        </section>

        <RouterLink class="iO-g2q_dictLink" :to="{ path: `/luyen-tap/part/${part}`, query: { mode: 'mix' } }">
          <span class="iO-g2q_dictIcon" aria-hidden="true"><TmIcon :d="info.skill === 'listening' ? I.headphones : I.bookOpen" :size="20" /></span>
          <span class="iO-g2q_dictText">
            <strong>Luyện trộn cả Part {{ part }}</strong>
            <small>Câu ngẫu nhiên từ mọi chuyên đề ({{ partTotal }} câu trong kho), chấm và giải thích ngay.</small>
          </span>
          <TmIcon class="iO-g2q_dictArrow" :d="I.arrowRight" :size="18" />
        </RouterLink>

        <details v-if="others.length" class="iO-g2q_topicDetails" open>
          <summary class="iO-g2q_topicSummary">
            <span class="iO-g2q_topicSummaryLeft"><TmIcon :d="I.book" :size="16" /><span>Chuyên đề khác</span><span class="iO-g2q_topicCountPill">{{ others.length }}</span></span>
          </summary>
          <ul class="iO-g2q_topicList" aria-label="Chuyên đề khác">
            <li v-for="t in others" :key="t.key">
              <RouterLink class="iO-g2q_topicRow" :data-status="t.status" :to="runLink(t.key)">
                <span class="iO-g2q_topicMain">
                  <span class="iO-g2q_topicName">{{ catLabel(t.key) }}</span>
                  <span class="iO-g2q_topicMeta">{{ meta(t) }}</span>
                </span>
                <template v-if="t.status !== 'new'">
                  <span class="iO-g2q_topicStatus">
                    <span class="RHQXDa_chip" :data-status="t.status">{{ STATUS_LABEL[t.status] }} · {{ t.done }} câu</span>
                  </span>
                  <span class="iO-g2q_topicScore" :data-status="t.status">{{ t.correct }}/{{ t.done }}<small>đúng</small></span>
                </template>
                <TmIcon v-else :d="I.chevronRight" :size="18" />
              </RouterLink>
            </li>
          </ul>
        </details>
      </article>
    </section>
  </div>
</template>
