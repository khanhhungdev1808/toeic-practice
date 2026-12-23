<script setup lang="ts">
import ReportButton from '@/components/ReportButton.vue'
/**
 * Trang kết quả thi thử. Markup theo trang kết quả gốc (lớp ulbD1q_* và i8pMJW_*),
 * dữ liệu lấy từ GET /attempts/{id} (attempt + các câu kèm đáp án và lựa chọn đã nộp).
 */
import { computed, nextTick, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api/client'
import type { Attempt, QuestionDetail } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import WrongWordsTicket from '@/components/exam/WrongWordsTicket.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useAsync } from '@/composables/useAsync'
import { catLabel } from '@/lib/categories'
import { PARTS, partInfo } from '@/lib/places'
import { sectionLabel } from '@/lib/testSources'
import { I } from '@/lib/tmIcons'

const route = useRoute()
const attempt = ref<Attempt | null>(null)
const questions = ref<QuestionDetail[]>([])

const { loading, error, run } = useAsync(async () => {
  const { data } = await api.get(`/attempts/${route.params.id}`)
  attempt.value = data.attempt
  questions.value = data.questions
})
onMounted(run)

const total = computed(() => questions.value.length || attempt.value?.total_questions || 0)
const correct = computed(() => questions.value.filter((q) => q.selected === q.answer).length)
const wrong = computed(() => questions.value.filter((q) => q.selected && q.selected !== q.answer))
const blank = computed(() => questions.value.filter((q) => !q.selected).length)
const answered = computed(() => total.value - blank.value)
// Đề gốc cần làm ít nhất 80% số câu thì điểm mới phản ánh trình độ
const minAnswered = computed(() => Math.ceil(total.value * 0.8))
const incomplete = computed(() => answered.value < minAnswered.value)

const seconds = computed(() => {
  const a = attempt.value
  if (!a?.submitted_at) return 0
  return Math.max(0, Math.round((+new Date(a.submitted_at) - +new Date(a.started_at)) / 1000))
})
const limitMinutes = computed(() => {
  const a = attempt.value
  return a ? Math.round((+new Date(a.deadline_at) - +new Date(a.started_at)) / 60000) : 0
})
const duration = computed(() => `${Math.floor(seconds.value / 60)}p ${String(seconds.value % 60).padStart(2, '0')}s`)
const pace = computed(() => answered.value ? Math.round(seconds.value / answered.value) : 0)
const score = computed(() => attempt.value?.total_score ?? attempt.value?.reading_score ?? attempt.value?.listening_score ?? null)
const scoreMax = computed(() => attempt.value?.total_score !== null ? 990 : 495)
/** Làm lại đúng kiểu thi vừa làm (cả đề, riêng Nghe/Đọc hay mini) */
const retryTo = computed(() => ({ path: `/de-thi/${attempt.value?.test?.slug}`, query: attempt.value?.section && attempt.value.section !== 'full' ? { section: attempt.value.section } : {} }))
const dateText = computed(() => attempt.value?.submitted_at ? new Date(attempt.value.submitted_at).toLocaleDateString('vi-VN') : '')

/** Nghe (Part 1–4) và Đọc (Part 5–7) */
const split = computed(() => (['lc', 'rc'] as const).map((k) => {
  const list = questions.value.filter((q) => (k === 'lc' ? q.part <= 4 : q.part >= 5))
  const ok = list.filter((q) => q.selected === q.answer).length
  return { k, label: k === 'lc' ? 'Nghe' : 'Đọc', ok, total: list.length, pct: list.length ? Math.round((100 * ok) / list.length) : 0 }
}).filter((s) => s.total))

/** Độ chính xác từng Part; Part yếu nhất (có làm) được đánh dấu */
const parts = computed(() => {
  const rows = PARTS.map((p) => {
    const list = questions.value.filter((q) => q.part === p.part)
    const ok = list.filter((q) => q.selected === q.answer).length
    const pct = list.length ? Math.round((100 * ok) / list.length) : 0
    return { ...p, ok, total: list.length, pct, level: pct >= 75 ? 'high' : pct >= 50 ? 'mid' : 'low' }
  }).filter((r) => r.total)
  const weakest = [...rows].sort((a, b) => a.pct - b.pct)[0]
  return rows.map((r) => ({ ...r, weak: r === weakest }))
})
const weakPart = computed(() => parts.value.find((p) => p.weak))

/** Part có nhiều câu sai nhất, để gợi ý chữa trước */
const focus = computed(() => {
  const counts = new Map<number, number>()
  wrong.value.forEach((q) => counts.set(q.part, (counts.get(q.part) ?? 0) + 1))
  const top = [...counts.entries()].sort((a, b) => b[1] - a[1])[0]
  return top ? { part: top[0], n: top[1] } : null
})

/** Phân tích theo chủ điểm (category), yếu nhất lên trước */
const cats = computed(() => {
  const map = new Map<string, { part: number; total: number; ok: number }>()
  for (const q of questions.value) {
    const key = q.category ?? 'Khác'
    const row = map.get(key) ?? { part: q.part, total: 0, ok: 0 }
    row.total++
    if (q.selected === q.answer) row.ok++
    map.set(key, row)
  }
  return [...map.entries()].map(([name, r]) => {
    const pct = Math.round((100 * r.ok) / r.total)
    return { name, ...r, pct, wrongN: r.total - r.ok }
  }).sort((a, b) => a.pct - b.pct || b.total - a.total)
})
const priority = computed(() => cats.value.filter((c) => c.pct < 60 && c.total >= 2).slice(0, 3))
const catGroups = computed(() => [
  { label: 'Nghe hiểu Parts 1–4', rows: cats.value.filter((c) => c.part <= 4) },
  { label: 'Đọc hiểu Parts 5–7', rows: cats.value.filter((c) => c.part >= 5) },
].filter((g) => g.rows.length))

function rating(pct: number) {
  if (pct < 50) return { cls: 'i8pMJW_badgeCritical', text: 'Lỗ hổng nghiêm trọng', color: 'var(--danger, #ef4444)' }
  if (pct < 75) return { cls: 'i8pMJW_badgeWarning', text: 'Cần cải thiện', color: 'var(--warning, #d97706)' }
  return { cls: 'i8pMJW_badgeGood', text: 'Vững', color: 'var(--success, #16a34a)' }
}
const drillLink = (c: { part: number; name: string }) => ({ path: `/luyen-tap/part/${c.part}`, query: { category: c.name } })

/* ---------- Xem lại bài làm ---------- */
const reviewOpen = ref(false)
const filter = ref<'wrong' | 'blank' | 'all'>('wrong')
const reviewEl = ref<HTMLElement | null>(null)
const numbered = computed(() => questions.value.map((q, i) => ({ q, n: i + 1 })))
const shown = computed(() => numbered.value.filter(({ q }) =>
  filter.value === 'all' || (filter.value === 'wrong' ? q.selected && q.selected !== q.answer : !q.selected)))

async function openReview(f: 'wrong' | 'blank' | 'all') {
  filter.value = f
  reviewOpen.value = true
  await nextTick()
  reviewEl.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}
const partName = (n: number) => partInfo(n).name
function choiceClass(q: QuestionDetail, label: string) {
  if (label === q.answer) return 'Qjk8aq_choiceCorrect'
  return label === q.selected ? 'Qjk8aq_choiceWrong' : ''
}
</script>

<template>
  <LoadingState :loading="loading" :error="error">
    <div v-if="attempt" class="h1dReq_resultsShell">
      <div class="ulbD1q_page">
        <!-- Điểm -->
        <section class="ulbD1q_report" aria-label="Điểm số">
          <div class="ulbD1q_hero">
            <div class="ulbD1q_print" aria-hidden="true"><span>Hà Nội</span></div>
            <div class="ulbD1q_heroMain">
              <h1 class="ulbD1q_eyebrow"><TmIcon :d="I.award" :size="16" /> Kết quả Thi thử TOEIC</h1>
              <div class="ulbD1q_scoreRow">
                <span class="ulbD1q_score">{{ correct }}</span>
                <span class="ulbD1q_scoreMax">/ {{ total }} câu đúng</span>
              </div>
              <div class="ulbD1q_chips">
                <template v-if="incomplete">
                  <span class="ulbD1q_unreliable">Chưa đủ câu</span>
                  <span class="ulbD1q_chip">Chưa đủ câu để ước tính trình độ</span>
                </template>
                <span v-else class="ulbD1q_chip">Ước tính {{ score ?? '—' }} / {{ scoreMax }} điểm</span>
              </div>
              <p class="ulbD1q_conditions" data-strict="true"><strong>Thi như thật</strong>Tính giờ, không tạm dừng</p>
              <p class="ulbD1q_testName">{{ attempt.test?.title }}{{ sectionLabel(attempt.section) ? ` · ${sectionLabel(attempt.section)}` : '' }} · {{ dateText }}</p>
            </div>
            <div class="ulbD1q_split" :data-incomplete="incomplete">
              <div v-for="s in split" :key="s.k" class="ulbD1q_splitRow">
                <div class="ulbD1q_splitHead"><span>{{ s.label }}</span><b>{{ s.ok }}</b><small>/ {{ s.total }} đúng</small></div>
                <div class="ulbD1q_splitBar"><i :style="{ width: `${s.pct}%` }" /></div>
              </div>
            </div>
          </div>
          <dl class="ulbD1q_facts">
            <div><dt>{{ incomplete ? 'Điểm quy đổi tạm' : 'Điểm quy đổi' }}</dt><dd>{{ score ?? '—' }}<small> / {{ scoreMax }}</small></dd></div>
            <div><dt>Sai / Bỏ trống</dt><dd>{{ wrong.length }}<small> sai · {{ blank }} trống</small></dd></div>
            <div><dt>Thời gian làm</dt><dd>{{ duration }}<small> / {{ limitMinutes }} phút</small></dd></div>
            <div><dt>Tốc độ TB</dt><dd>{{ pace }}<small> giây/câu</small></dd></div>
          </dl>
        </section>

        <p v-if="incomplete" class="ulbD1q_incompleteNote" role="note">
          Bài nộp khi mới làm {{ answered }}/{{ total }} câu nên chưa phản ánh trình độ. Cần làm ít nhất {{ minAnswered }} câu để tính tiến bộ.
        </p>

        <!-- Bước tiếp theo: chữa câu sai -->
        <section class="ulbD1q_nextStep" aria-label="Ôn bài vừa thi">
          <p v-if="focus" class="ulbD1q_focusLine"><b>Part {{ focus.part }}</b> · {{ focus.n }} trong {{ wrong.length }} câu sai</p>
          <p v-else class="ulbD1q_focusLine"><b>Không có câu sai</b> · {{ blank ? `${blank} câu bỏ trống` : 'làm tốt lắm' }}</p>
          <div class="ulbD1q_actions">
            <button v-if="wrong.length" type="button" class="ulbD1q_reviewBtn" @click="openReview('wrong')"><TmIcon :d="I.search" :size="16" /> Chữa {{ wrong.length }} câu sai</button>
            <button v-else type="button" class="ulbD1q_reviewBtn" @click="openReview('all')"><TmIcon :d="I.search" :size="16" /> Xem lại bài làm</button>
            <RouterLink v-if="wrong.length" to="/hoc/so-tay" class="ulbD1q_retryBtn"><TmIcon :d="I.rotate" :size="16" /> Làm lại {{ wrong.length }} câu sai</RouterLink>
            <RouterLink v-else :to="retryTo" class="ulbD1q_retryBtn"><TmIcon :d="I.rotate" :size="16" /> Làm lại đề này</RouterLink>
          </div>
          <p class="ulbD1q_notebook">
            <TmIcon :d="I.notebook" :size="16" />
            <span><RouterLink to="/hoc/so-tay">Câu sai được lưu vào Sổ tay</RouterLink>.{{ blank ? ` ${blank} câu bỏ trống không được lưu.` : '' }}</span>
          </p>
        </section>

        <!-- Ôn từ trong câu sai: thẻ vé + Flashcard / Quiz ngay trên trang, như bản gốc -->
        <WrongWordsTicket v-if="wrong.length" :key="attempt.id" :questions="wrong" />

        <div class="ulbD1q_more">
          <details v-if="weakPart">
            <summary>Luyện thêm theo kết quả</summary>
            <div class="ulbD1q_next">
              <RouterLink class="ulbD1q_tile ulbD1q_tileWeak" :to="`/luyen-tap/part/${weakPart.part}`">
                <span class="ulbD1q_tileIcon"><TmIcon :d="I.zap" :size="18" /></span>
                <span class="ulbD1q_tileBody">
                  <strong>Luyện Part {{ weakPart.part }}: {{ weakPart.name }} ({{ weakPart.pct }}% đúng)</strong>
                  <small>{{ weakPart.desc }}</small>
                </span>
                <TmIcon :d="I.arrowRight" :size="16" />
              </RouterLink>
              <div v-if="priority.length" class="ulbD1q_skillList">
                <h3 class="ulbD1q_groupLabel">Kỹ năng nên sửa trước, theo số câu sai</h3>
                <ul class="ulbD1q_debriefActions">
                  <li v-for="c in priority" :key="c.name">
                    <RouterLink class="ulbD1q_skillRow" :to="drillLink(c)">
                      <span class="ulbD1q_tileBody"><strong>{{ catLabel(c.name) }}</strong><small>Đang đúng {{ c.pct }}%</small></span>
                      <b class="ulbD1q_points">{{ c.wrongN }} câu</b>
                      <TmIcon :d="I.arrowRight" :size="16" />
                    </RouterLink>
                  </li>
                </ul>
              </div>
            </div>
          </details>

          <details>
            <summary>Độ chính xác từng Part</summary>
            <div class="ulbD1q_partGroups">
              <div v-for="g in [{ l: 'Nghe', rows: parts.filter((p) => p.part <= 4) }, { l: 'Đọc', rows: parts.filter((p) => p.part >= 5) }].filter((x) => x.rows.length)" :key="g.l" class="ulbD1q_partGroup">
                <h3 class="ulbD1q_groupLabel">{{ g.l }}</h3>
                <ul class="ulbD1q_parts">
                  <li v-for="p in g.rows" :key="p.part" :data-weak="p.weak">
                    <span class="ulbD1q_partName">Part {{ p.part }}: {{ p.name }}</span>
                    <span class="ulbD1q_partBar" :data-level="p.level"><i :style="{ width: `${p.pct}%` }" /></span>
                    <span class="ulbD1q_partCount">{{ p.ok }}/{{ p.total }}</span>
                    <b class="ulbD1q_partPct" :data-level="p.level">{{ p.pct }}%</b>
                  </li>
                </ul>
              </div>
            </div>
          </details>

          <details>
            <summary>Nhịp độ và thời gian làm bài</summary>
            <section class="ulbD1q_card" aria-label="Nhịp độ">
              <h2 class="ulbD1q_cardTitle"><TmIcon :d="I.clock" :size="18" /> Nhịp độ làm bài</h2>
              <ul style="margin: 0; padding-left: 18px; display: grid; gap: 6px; font-size: 0.88rem; line-height: 1.5">
                <li>Đã làm {{ answered }}/{{ total }} câu trong {{ duration }} (giới hạn {{ limitMinutes }} phút).</li>
                <li v-if="answered">Trung bình {{ pace }} giây cho mỗi câu đã làm.</li>
                <li v-if="blank">Bạn còn {{ blank }} câu trống. Dùng bảng câu hỏi để rà lại trước khi nộp bài.</li>
              </ul>
            </section>
          </details>

          <details v-if="cats.length">
            <summary>Phân tích lỗi theo chủ điểm</summary>
            <div class="i8pMJW_container">
              <div class="i8pMJW_headerBox">
                <div class="i8pMJW_titleRow"><TmIcon :d="I.target" :size="20" /><span>Bóc tách lỗ hổng kiến thức</span></div>
                <p class="i8pMJW_subtitle">Độ chính xác theo từng dạng câu trong bài vừa làm.</p>
              </div>
              <div v-if="priority.length" class="i8pMJW_prioritySection">
                <div class="i8pMJW_priorityHeader">
                  <div class="i8pMJW_priorityTitle"><TmIcon :d="I.alertCircle" :size="18" /><span>Chủ điểm cần ưu tiên khắc phục</span></div>
                  <span style="font-size: 0.8rem; color: var(--text-secondary)">Xếp theo tỷ lệ sai cao nhất</span>
                </div>
                <div class="i8pMJW_priorityGrid">
                  <div v-for="c in priority" :key="c.name" class="i8pMJW_priorityCard">
                    <div class="i8pMJW_priorityCardTop">
                      <div class="i8pMJW_priorityCardTitleRow">
                        <div>
                          <div class="i8pMJW_priorityCardName">{{ catLabel(c.name) }}</div>
                          <div class="i8pMJW_priorityCardSub">Part {{ c.part }} • {{ c.name }}</div>
                        </div>
                        <span :class="rating(c.pct).cls">{{ rating(c.pct).text }}</span>
                      </div>
                      <div class="i8pMJW_statRow">
                        <span style="color: var(--text-secondary)">Độ chính xác:</span>
                        <span class="i8pMJW_statAccuracy" :style="{ color: rating(c.pct).color }">{{ c.pct }}%</span>
                        <span style="font-size: 0.8rem; color: var(--text-secondary)">(Sai {{ c.wrongN }}/{{ c.total }} câu)</span>
                      </div>
                    </div>
                    <RouterLink class="i8pMJW_drillBtn" :to="drillLink(c)"><TmIcon :d="I.zap" :size="16" /><span>Luyện {{ catLabel(c.name) }} ngay</span></RouterLink>
                  </div>
                </div>
              </div>
              <div v-for="g in catGroups" :key="g.label" class="i8pMJW_breakdownSection" style="margin-bottom: 28px">
                <div class="i8pMJW_breakdownTitle"><span>Bóc tách {{ g.label }} ({{ g.rows.length }} dạng câu hỏi)</span></div>
                <div class="i8pMJW_tableWrapper">
                  <table class="i8pMJW_breakdownTable">
                    <thead><tr><th>Dạng câu hỏi</th><th>Số câu đúng</th><th style="width: 40%">Độ chính xác</th><th>Đánh giá</th><th>Hành động</th></tr></thead>
                    <tbody>
                      <tr v-for="c in g.rows" :key="c.name">
                        <td><div class="i8pMJW_subSkillCell"><span class="i8pMJW_subSkillNameVi">{{ catLabel(c.name) }}</span></div></td>
                        <td><strong>{{ c.ok }} / {{ c.total }}</strong></td>
                        <td>
                          <div class="i8pMJW_progressContainer">
                            <div class="i8pMJW_progressBarTrack"><div class="i8pMJW_progressBarFill" :style="{ width: `${c.pct}%`, backgroundColor: rating(c.pct).color }" /></div>
                            <span class="i8pMJW_progressPercent" :style="{ color: rating(c.pct).color }">{{ c.pct }}%</span>
                          </div>
                        </td>
                        <td><span :class="rating(c.pct).cls">{{ rating(c.pct).text }}</span></td>
                        <td><RouterLink :to="drillLink(c)">Luyện ngay <TmIcon :d="I.arrowRight" :size="14" /></RouterLink></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </details>

          <!-- Xem lại từng câu: thẻ câu hỏi dùng chung kiểu với Sổ tay -->
          <details ref="reviewEl" :open="reviewOpen" @toggle="reviewOpen = ($event.target as HTMLDetailsElement).open">
            <summary>Xem lại bài làm</summary>
            <div style="display: grid; gap: 14px; padding-top: 12px">
              <div class="Qjk8aq_segmented" role="group" aria-label="Lọc câu">
                <button v-for="f in [{ k: 'wrong', l: 'Câu sai', n: wrong.length }, { k: 'blank', l: 'Bỏ trống', n: blank }, { k: 'all', l: 'Tất cả', n: total }] as const" :key="f.k"
                  type="button" class="Qjk8aq_segBtn" :class="{ Qjk8aq_segBtnActive: filter === f.k }" @click="filter = f.k">{{ f.l }} <span class="Qjk8aq_segCount">{{ f.n }}</span></button>
              </div>
              <article v-for="{ q, n } in shown" :key="q.id" class="Qjk8aq_qCard">
                <header class="Qjk8aq_qHead">
                  <div class="Qjk8aq_qHeadLeft">
                    <span class="Qjk8aq_partBadge">P{{ q.part }}</span>
                    <div>
                      <div class="Qjk8aq_qTitle">Câu {{ n }}<span class="Qjk8aq_qPartName">{{ partName(q.part) }}</span></div>
                      <div class="Qjk8aq_qSource">{{ q.selected ? `Bạn chọn (${q.selected}) · đáp án (${q.answer})` : `Bỏ trống · đáp án (${q.answer})` }}</div>
                    </div>
                  </div>
                  <div class="Qjk8aq_qStatus">
                    <span v-if="q.selected === q.answer" class="Qjk8aq_masteredChip">Đúng</span>
                    <span v-else class="Qjk8aq_wrongChip">{{ q.selected ? 'Sai' : 'Bỏ trống' }}</span>
                  </div>
                </header>
                <div v-if="q.category" class="Qjk8aq_tagsRow"><span class="Qjk8aq_subCategoryBadge">{{ catLabel(q.category) }}</span></div>
                <audio v-if="q.audio_url || q.group?.audio_url" :src="(q.audio_url || q.group?.audio_url)!" controls style="width: 100%" />
                <img v-if="q.image_url || q.group?.image_url" :src="(q.image_url || q.group?.image_url)!" alt="" style="max-height: 280px; border-radius: 14px" />
                <p v-if="q.group?.passage" class="Qjk8aq_qText" style="white-space: pre-line"><span>{{ q.group.passage }}</span></p>
                <p v-if="q.stem" class="Qjk8aq_qText"><span>{{ q.stem }}</span></p>
                <ul class="Qjk8aq_choiceList">
                  <li v-for="c in q.choices" :key="c.label" class="Qjk8aq_choice" :class="choiceClass(q, c.label)">
                    <span class="Qjk8aq_choiceKey">{{ c.label }}</span><span>{{ c.text }}</span>
                  </li>
                </ul>
                <div v-if="q.explanation || q.transcript || q.group?.transcript || q.translation || q.tip" class="Qjk8aq_explanation">
                  <p v-if="q.transcript || q.group?.transcript" style="white-space: pre-line"><b>Transcript:</b> {{ q.transcript || q.group?.transcript }}</p>
                  <p v-if="q.translation" style="white-space: pre-line"><b>Dịch:</b> {{ q.translation }}</p>
                  <p v-if="q.explanation" style="white-space: pre-line"><b>Phân tích:</b> {{ q.explanation }}</p>
                  <p v-if="q.tip" style="white-space: pre-line"><b>Mẹo:</b> {{ q.tip }}</p>
                </div>
                <ReportButton :question-id="q.id" />
              </article>
              <p v-if="!shown.length" class="Qjk8aq_mutedNote">Không có câu nào.</p>
            </div>
          </details>
        </div>

        <nav class="ulbD1q_links" aria-label="Liên kết khác">
          <RouterLink class="ulbD1q_link" :to="retryTo"><TmIcon :d="I.rotate" :size="16" /> Làm lại đề này</RouterLink>
          <RouterLink class="ulbD1q_link" to="/tien-do"><TmIcon :d="I.target" :size="16" /> Xem tiến độ</RouterLink>
          <RouterLink class="ulbD1q_link" to="/de-thi"><TmIcon :d="I.fileText" :size="16" /> Chọn đề tiếp theo</RouterLink>
          <RouterLink class="ulbD1q_link" to="/"><TmIcon :d="I.home" :size="16" /> Về trang chủ</RouterLink>
        </nav>
      </div>
    </div>
  </LoadingState>
</template>
