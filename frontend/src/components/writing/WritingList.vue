<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { api } from '@/api/client'
import type { WritingRules, WritingTaskSummary, WritingType } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import WritingFeedback from '@/components/writing/WritingFeedback.vue'
import WritingTranslate from '@/components/writing/WritingTranslate.vue'
import { useAsync } from '@/composables/useAsync'
import { I } from '@/lib/tmIcons'
import { WRITING_INTRO, WRITING_SCALE, WRITING_SEGMENTS, loadDraft, type WritingFilter } from '@/lib/writing'
import { useAuthStore } from '@/stores/auth'

/** Danh sách đề Luyện viết: chọn dạng, gợi ý hôm nay, lưới thẻ đề theo nhóm Câu 1–5 / 6–7 / 8 */
const emit = defineEmits<{ open: [slug: string] }>()
const auth = useAuthStore()

const tasks = ref<WritingTaskSummary[]>([])
const types = ref<Record<WritingType, WritingRules> | null>(null)
const aiEnabled = ref(false)
const { loading, error, run } = useAsync(async () => {
  const { data } = await api.get('/writing/tasks')
  tasks.value = data.data
  types.value = data.meta.types
  aiEnabled.value = data.meta.ai_enabled
})
onMounted(run)

const filter = ref<WritingFilter>('all')
const groups = computed(() =>
  (['sentence', 'email', 'essay'] as WritingType[])
    .filter((t) => filter.value === 'all' || filter.value === t)
    .map((t) => ({ type: t, rules: types.value?.[t], tasks: tasks.value.filter((x) => x.type === t) }))
    .filter((g) => g.tasks.length),
)

const hasDraft = (slug: string) => !!loadDraft(slug)?.some((a) => a.trim())
// Mức màu của ô điểm (CSS gốc có data-level good/weak): >= 80% tốt, dưới 50% cần luyện, ở giữa để mặc định
const scoreLevel = (l: { score: number; max: number }) => (l.score / l.max >= 0.8 ? 'good' : l.score / l.max < 0.5 ? 'weak' : undefined)
const shortDate = (iso: string) => new Date(iso).toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit' })

// Mỗi nhóm 6 đề một trang như trang gốc
const PER_PAGE = 6
const page = reactive<Record<WritingType, number>>({ sentence: 1, email: 1, essay: 1 })
const pageOf = (type: WritingType, list: WritingTaskSummary[]) => list.slice((page[type] - 1) * PER_PAGE, page[type] * PER_PAGE)

// Gợi ý hôm nay: đổi theo ngày để mỗi ngày gặp một đề khác, không cần lưu gì
const suggestion = computed(() => {
  if (filter.value === 'translate') return null
  const list = filter.value === 'all' ? tasks.value : tasks.value.filter((t) => t.type === filter.value)
  if (!list.length) return null
  const day = Math.floor(Date.now() / 86_400_000)
  return list[day % list.length]
})

// Mẫu chấm minh hoạ (giống trang gốc) để người học biết AI sẽ nhận xét thế nào
const SAMPLE = {
  score: 3,
  max: 4,
  level: 'Khá · Đạt yêu cầu ETS',
  summary: 'Giải quyết đủ 2 yêu cầu của email và giữ giọng lịch sự. Cần sửa giới từ và chia thì ở 2 câu để lên mức 4/4.',
  items: [],
  fixes: [
    { before: 'I am writing to inform that we will discuss about the schedule in Friday.', after: 'I am writing to inform you that we will discuss the schedule on Friday.', note: '“inform” cần tân ngữ (“inform you”), “discuss” không đi kèm “about”, và thứ trong tuần dùng “on”.' },
    { before: 'Please tell me if you have any problem with this time.', after: 'Please let me know if this time works for you.', note: 'Cách diễn đạt lịch sự, chuẩn email công sở TOEIC hơn.' },
  ],
  tip: 'Mẹo lên 4/4: luôn kết email bằng lời đề nghị hành động rõ ràng (VD: “Could you confirm by Thursday afternoon?”).',
}
</script>

<template>
  <div class="JWTDEa_container" data-practice-panel="writing">
    <div class="zbRorW_postcard" data-scene="lai-thieu">
      <div class="zbRorW_cover">
        <div class="zbRorW_copy">
          <header class="JWTDEa_head">
            <div class="JWTDEa_headText">
              <h1 class="JWTDEa_title">Luyện viết</h1>
              <p class="JWTDEa_subtitle">Viết có bấm giờ và xem bài mẫu.</p>
            </div>
            <RouterLink v-if="!auth.isLoggedIn" class="JWTDEa_secondaryBtn" to="/login?redirect=/luyen-tap/viet" title="Viết và xem bài mẫu không cần tài khoản">Đăng nhập để AI chấm</RouterLink>
            <div class="JWTDEa_guideTools">
              <details class="gzIYeG_wrap">
                <summary class="gzIYeG_trigger">Xem mẫu chấm bài viết <TmIcon :d="I.chevronDown" :size="16" /></summary>
                <WritingFeedback :feedback="SAMPLE" label="Mẫu: Part 2 · Phản hồi Email công sở" />
              </details>
            </div>
          </header>
        </div>
        <button v-if="suggestion" type="button" class="zbRorW_view" aria-label="Mở bưu thiếp Gốm Lái Thiêu · Thử 1 đề" @click="emit('open', suggestion.slug)">
          <span class="zbRorW_landscape JWTDEa_scene" />
          <span class="zbRorW_location"><TmIcon :d="I.mapPin" :size="14" /> Gốm Lái Thiêu</span>
          <span class="zbRorW_postage" aria-hidden="true"><LogoMark :size="40" /></span>
          <span class="zbRorW_open">Thử 1 đề <TmIcon :d="I.chevronRight" /></span>
        </button>
      </div>
    </div>

    <div class="JWTDEa_pickers">
      <div class="JWTDEa_segments" role="group" aria-label="Dạng bài luyện viết">
        <button v-for="s in WRITING_SEGMENTS" :key="s.key" type="button" class="JWTDEa_segment" :aria-label="s.full" :aria-pressed="filter === s.key" @click="filter = s.key">
          <span class="JWTDEa_fullName">{{ s.full }}</span>
          <span class="JWTDEa_shortName">{{ s.short }}</span>
        </button>
      </div>
    </div>

    <LoadingState :loading="loading" :error="error">
      <p v-if="!tasks.length" class="JWTDEa_typeIntro">
        Chưa có đề viết. Chạy <code>php artisan toeic:import-writing</code> để nhập đề từ <code>database/private-data/writing</code>.
      </p>

      <button v-if="suggestion" type="button" class="JWTDEa_ticket" data-suggestion="new" @click="emit('open', suggestion.slug)">
        <span class="JWTDEa_ticketInfo">
          <small><TmIcon :d="I.ticket" :size="14" /> Gợi ý hôm nay</small>
          <strong>{{ suggestion.title }}</strong>
          <span>{{ types?.[suggestion.type].label }} · {{ types?.[suggestion.type].minutes }} phút</span>
        </span>
        <span class="JWTDEa_ticketAction">Bắt đầu <TmIcon :d="I.arrowRight" /></span>
      </button>

      <section v-for="g in groups" :id="`group-${g.type}`" :key="g.type" class="JWTDEa_group" :aria-labelledby="`group-${g.type}-title`">
        <h2 :id="`group-${g.type}-title`" class="JWTDEa_groupTitle">
          <span class="JWTDEa_questionRange">{{ g.rules?.questions }}</span> {{ g.rules?.label }}
        </h2>
        <p class="JWTDEa_typeIntro">{{ WRITING_INTRO[g.type] }} <span class="JWTDEa_typeMeta">{{ WRITING_SCALE[g.type] }}</span></p>
        <ul class="JWTDEa_taskGrid">
          <li v-for="t in pageOf(g.type, g.tasks)" :key="t.slug">
            <button :id="`task-${t.slug}`" type="button" class="JWTDEa_taskCard" @click="emit('open', t.slug)">
              <span v-if="t.thumbs.length" class="FARPzq_thumbStack" aria-hidden="true">
                <img v-for="src in t.thumbs" :key="src" alt="" loading="lazy" :src="src" />
              </span>
              <TmIcon v-else class="JWTDEa_taskGlyph" :d="I.pencil" :size="18" />
              <span class="JWTDEa_taskText">
                <strong>{{ t.title }} <small v-if="t.level">· {{ t.level }}</small></strong>
                <span class="JWTDEa_taskPreview">{{ t.focus ?? t.preview }}</span>
                <span v-if="hasDraft(t.slug)" class="FARPzq_draftChip">Đang viết dở</span>
              </span>
              <span v-if="t.last" class="JWTDEa_taskScore" :data-level="scoreLevel(t.last)">{{ t.last.score }}/{{ t.last.max }}<small>{{ shortDate(t.last.at) }}</small></span>
              <span v-else class="FARPzq_cardIcon" aria-hidden="true"><TmIcon :d="I.arrowRight" /></span>
            </button>
          </li>
        </ul>
        <nav v-if="g.tasks.length > PER_PAGE" class="eF7rIG_bar eF7rIG_compact" :aria-label="`Phân trang ${g.rules?.label}`">
          <p class="eF7rIG_summary" aria-live="polite">
            Hiển thị <b>{{ (page[g.type] - 1) * PER_PAGE + 1 }}–{{ Math.min(page[g.type] * PER_PAGE, g.tasks.length) }}</b> / {{ g.tasks.length }} đề
          </p>
          <div class="eF7rIG_controls">
            <button type="button" class="eF7rIG_stepBtn" :disabled="page[g.type] === 1" aria-label="Trang trước" @click="page[g.type]--">
              <TmIcon :d="I.chevronLeft" :size="16" /><span class="eF7rIG_stepLabel">Trước</span>
            </button>
            <ol class="eF7rIG_pages">
              <li v-for="n in Math.ceil(g.tasks.length / PER_PAGE)" :key="n">
                <button type="button" class="eF7rIG_pageBtn" :aria-current="n === page[g.type] ? 'page' : undefined" :aria-label="`Trang ${n}`" @click="page[g.type] = n">{{ n }}</button>
              </li>
            </ol>
            <button type="button" class="eF7rIG_stepBtn" :disabled="page[g.type] * PER_PAGE >= g.tasks.length" aria-label="Trang sau" @click="page[g.type]++">
              <span class="eF7rIG_stepLabel">Sau</span><TmIcon :d="I.chevronRight" :size="16" />
            </button>
          </div>
        </nav>
      </section>
      <!-- Khung dịch câu luôn ở cuối như trang gốc; chọn "Dịch" thì chỉ còn khung này và mở sẵn -->
      <WritingTranslate v-if="filter === 'all' || filter === 'translate'" :open="filter === 'translate'" />
      <p v-if="tasks.length && !aiEnabled" class="JWTDEa_privacy">
        AI chấm đang tắt: thêm <code>ANTHROPIC_API_KEY</code> vào <code>backend/.env</code> để bật. Không có AI bạn vẫn viết, tự kiểm tra và xem bài mẫu được.
      </p>
    </LoadingState>
  </div>
</template>
