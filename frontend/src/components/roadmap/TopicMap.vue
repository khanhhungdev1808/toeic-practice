<script setup lang="ts">
import { computed, ref } from 'vue'
import type { Stats } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { passMark, STATUS_LABEL, type TopicStatus } from '@/lib/practice'
import { mergeTopics, TOPIC_GROUPS } from '@/lib/topics'
import { I } from '@/lib/tmIcons'

/** "Bản đồ chủ đề": mọi dạng câu trong kho, gom theo nhóm Part, kèm trạng thái đạt mốc */
const props = defineProps<{ cats: { part: number; category: string | null; total: number }[]; stats: Stats | null }>()

const filter = ref<TopicStatus | 'all'>('all')
const open = ref<string[]>([])

const rows = computed(() => mergeTopics(props.cats, props.stats))
const count = (s: TopicStatus) => rows.value.filter((r) => r.status === s).length
const ORDER: TopicStatus[] = ['weak', 'learning', 'new', 'passed']
const groups = computed(() =>
  TOPIC_GROUPS.map((g) => {
    const all = rows.value.filter((r) => r.group === g.title)
    return { ...g, all, shown: all.filter((r) => filter.value === 'all' || r.status === filter.value) }
  }).filter((g) => g.shown.length),
)
function toggle(t: string) {
  open.value = open.value.includes(t) ? open.value.filter((x) => x !== t) : [...open.value, t]
}
</script>

<template>
  <p class="ZYEe4a_topicMapSub">
    Tổng hợp từ các câu bạn đã làm (luyện tập, thi thử). Cần ít nhất 10 câu mỗi dạng để xét.
    Mốc đạt theo mục tiêu của bạn: <strong>từ khoảng {{ passMark() }}% câu đúng</strong>.
  </p>
  <div class="ZYEe4a_topicStackBar" aria-hidden="true">
    <span v-for="s in ORDER" v-show="count(s)" :key="s" :data-status="s" :style="{ flexGrow: count(s) }" />
  </div>
  <div class="ZYEe4a_topicFilters">
    <button type="button" class="ZYEe4a_topicFilterBtn" :class="{ ZYEe4a_topicFilterActive: filter === 'all' }" @click="filter = 'all'">Tất cả <strong>{{ rows.length }}</strong></button>
    <button v-for="s in ORDER" :key="s" type="button" class="ZYEe4a_topicFilterBtn" :class="{ ZYEe4a_topicFilterActive: filter === s }" @click="filter = s">
      <span class="ZYEe4a_topicDot" :data-status="s" />{{ STATUS_LABEL[s] }} <strong>{{ count(s) }}</strong>
    </button>
  </div>
  <div class="ZYEe4a_topicGroups">
    <div v-for="g in groups" :key="g.title" class="ZYEe4a_topicGroup">
      <button type="button" class="ZYEe4a_topicGroupHeader" :aria-expanded="open.includes(g.title)" @click="toggle(g.title)">
        <span class="ZYEe4a_topicGroupTitle">{{ g.title }}</span>
        <span class="ZYEe4a_topicGroupDots"><span v-for="r in g.all" :key="r.label" class="ZYEe4a_topicDot" :data-status="r.status" /></span>
        <span class="ZYEe4a_topicGroupCount">{{ g.all.filter((r) => r.status === 'passed').length }}/{{ g.all.length }} đạt</span>
        <TmIcon :d="I.chevronDown" :size="16" />
      </button>
      <template v-if="open.includes(g.title)">
        <RouterLink v-for="r in g.shown" :key="r.label" class="ZYEe4a_topicRow" :to="{ path: `/luyen-tap/part/${r.part}`, query: { category: r.category } }">
          <div class="ZYEe4a_topicRowMain">
            <span class="ZYEe4a_topicDot" :data-status="r.status" />
            <span class="ZYEe4a_topicName">{{ r.label }}</span>
            <span class="RHQXDa_chip" :data-status="r.status">{{ STATUS_LABEL[r.status] }}</span>
          </div>
          <div class="ZYEe4a_topicRowMeta">
            <span>{{ r.total ? `Đúng ${r.correct}/${r.total} · ${r.accuracy}%` : 'Chưa làm câu nào' }}</span>
            <span>mốc {{ passMark(r.part) }}%</span>
            <span class="ZYEe4a_topicPracticeLink">Luyện <TmIcon :d="I.arrowRight" :size="12" /></span>
          </div>
          <div class="ZYEe4a_topicBar"><span :style="{ width: `${r.accuracy}%` }" /></div>
        </RouterLink>
      </template>
    </div>
  </div>
</template>
