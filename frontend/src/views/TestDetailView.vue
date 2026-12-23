<script setup lang="ts">
import ScoreAccuracy from '@/components/stats/ScoreAccuracy.vue'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '@/api/client'
import type { Attempt, Test } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useAsync } from '@/composables/useAsync'
import { timeAgo } from '@/lib/daily'
import { partInfo } from '@/lib/places'
import { SECTION_MINI_COUNT, SECTIONS } from '@/lib/testSources'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

/**
 * Phòng chờ trước khi thi (markup gốc VtXzBa_*): chọn đề, chọn cách làm, xem cấu trúc đề và quy tắc.
 * - "Thi như thật": vào /thi/:slug, có đồng hồ, nộp bài được chấm thang 990 (cần đăng nhập).
 * - "Luyện tập": luyện lần lượt từng Part của đề, chấm từng câu, không tính giờ.
 */
const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const tests = ref<Test[]>([])
const attempts = ref<Attempt[]>([])
const mode = ref<'exam' | 'practice'>('exam')

/** ?section=lc|rc|mini: phòng chờ cho phần thi rút từ đề; không có thì là cả đề */
const section = computed(() => (route.query.section === 'lc' || route.query.section === 'rc' || route.query.section === 'mini' ? route.query.section : null))
const info = computed(() => (section.value ? SECTIONS[section.value] : null))

const { error, run } = useAsync(async () => {
  tests.value = (await api.get('/tests')).data.data
  if (auth.isLoggedIn) attempts.value = (await api.get('/attempts')).data.data
})
onMounted(run)

const test = computed(() => tests.value.find((t) => t.slug === route.params.slug) ?? null)
watch(test, (t) => t && (document.title = `${t.title} | TOEIC Practice`))

const parts = computed(() =>
  Object.entries(test.value?.parts ?? {})
    .filter(([p]) => !info.value || info.value.parts(Number(p)))
    .map(([p, n]) => ({
      part: Number(p), name: partInfo(Number(p)).name, skill: partInfo(Number(p)).skill,
      count: section.value === 'mini' ? Math.min(n, SECTION_MINI_COUNT[Number(p)] ?? n) : n,
    })),
)
const minutes = computed(() => info.value?.minutes ?? test.value?.duration_minutes ?? 0)
const questionCount = computed(() => (section.value ? sum(parts.value) : test.value?.questions_count ?? 0))
const listening = computed(() => parts.value.filter((p) => p.skill === 'listening'))
const reading = computed(() => parts.value.filter((p) => p.skill === 'reading'))
const sum = (list: { count: number }[]) => list.reduce((s, p) => s + p.count, 0)
/** Giờ gợi ý cho Part đọc, giống phòng thi thật (tổng 75 phút cho 100 câu) */
const PACE: Record<number, string> = { 5: '≤ 25s/câu', 6: '≤ 35s/câu', 7: '≤ 60s/câu' }
const myAttempts = computed(() => attempts.value.filter((a) => a.test?.slug === route.params.slug && a.submitted_at).slice(0, 3))
const state = computed(() => (!section.value && test.value?.in_progress ? 'Đang làm' : test.value?.attempts_count ? 'Đã làm' : 'Chưa làm'))

function changeTest(e: Event) {
  router.push({ path: `/de-thi/${(e.target as HTMLSelectElement).value}`, query: route.query })
}
function start() {
  if (!test.value) return
  const to = { path: `/thi/${test.value.slug}`, query: section.value ? { section: section.value } : {} }
  if (mode.value === 'practice' && !section.value) {
    router.push({ path: `/luyen-tap/part/${parts.value[0]?.part ?? 5}`, query: { test: test.value.slug } })
  } else if (!auth.isLoggedIn) {
    router.push({ name: 'login', query: { redirect: router.resolve(to).fullPath } })
  } else router.push(to)
}
</script>

<template>
  <div class="VtXzBa_page">
    <RouterLink class="VtXzBa_back" to="/de-thi"><TmIcon :d="I.arrowLeft" /> Quay lại</RouterLink>
    <p v-if="error" class="_4cx38G_empty">Không tải được đề: {{ error }}</p>

    <div v-if="test" class="VtXzBa_pass">
      <header class="VtXzBa_head GoTIAa_poster">
        <span class="GoTIAa_tower GoTIAa_view" aria-hidden="true" />
        <p class="VtXzBa_eyebrow">{{ info?.title ?? 'Phòng thi TOEIC' }}</p>
        <h1 class="VtXzBa_title">{{ test.title }}</h1>
        <div class="VtXzBa_meta"><TmIcon :d="I.clock" /> {{ minutes }} phút<span>·</span> {{ questionCount }} câu</div>
        <div v-if="listening.length && reading.length" class="VtXzBa_itinerary">
          <span>Nghe <b>{{ sum(listening) }} câu</b></span>
          <span>Đọc <b>{{ sum(reading) }} câu</b></span>
        </div>
      </header>

      <div class="VtXzBa_setup">
        <div class="VtXzBa_fields">
          <label class="VtXzBa_field">Đề thi
            <select :value="test.slug" @change="changeTest">
              <option v-for="t in tests" :key="t.slug" :value="t.slug">{{ t.title }}{{ t.attempts_count ? ' · đã làm' : '' }}</option>
            </select>
          </label>
          <div class="VtXzBa_field">Trạng thái
            <div class="dHdJ7G_links" style="align-items: center">
              <span class="GLHxua_chip">{{ state }}</span>
              <span v-if="test.best_score" class="dHdJ7G_link" style="text-decoration: none">Cao nhất: <b>{{ test.best_score }}</b>/990</span>
              <RouterLink class="dHdJ7G_link" to="/de-thi">Xem tất cả đề</RouterLink>
            </div>
          </div>
        </div>

        <div class="VtXzBa_choice">
          <div v-if="!section" class="VtXzBa_modes" role="group" aria-label="Cách làm bài">
            <button type="button" :aria-pressed="mode === 'exam'" @click="mode = 'exam'"><TmIcon :d="I.clock" /> Thi như thật</button>
            <button type="button" :aria-pressed="mode === 'practice'" @click="mode = 'practice'"><TmIcon :d="I.bookOpen" /> Luyện tập</button>
          </div>
          <p class="VtXzBa_pickerNote" aria-live="polite">
            {{ mode === 'exam' || section
              ? `Đồng hồ ${minutes} phút, hết giờ tự nộp. Chấm điểm và xem lời giải sau khi nộp${auth.isLoggedIn ? '' : ' (cần đăng nhập)'}.`
              : 'Luyện lần lượt từng Part của đề, chấm và giải thích ngay từng câu, không tính giờ.' }}
          </p>
        </div>
        <div class="VtXzBa_start">
          <button type="button" class="VtXzBa_startBtn" @click="start">
            <span>{{ !section && test.in_progress && mode === 'exam' ? 'Làm tiếp' : (mode === 'exam' || section) && !auth.isLoggedIn ? 'Đăng nhập để thi' : 'Bắt đầu' }}</span>
            <TmIcon :d="I.arrowRight" />
          </button>
        </div>
      </div>

    </div>

    <template v-if="test">
      <div v-if="parts.length" class="orxUwW_wrap" role="group" aria-label="Luyện riêng từng Part">
        <span class="orxUwW_label">Hoặc luyện riêng một Part</span>
        <div class="orxUwW_groups">
          <div v-for="g in [{ label: 'Nghe', list: listening }, { label: 'Đọc', list: reading }].filter((x) => x.list.length)" :key="g.label" class="orxUwW_group" :style="{ flexGrow: g.list.length }">
            <span class="orxUwW_groupLabel">{{ g.label }}</span>
            <div class="orxUwW_chips">
              <RouterLink v-for="p in g.list" :key="p.part" class="orxUwW_chip" :title="`Part ${p.part}: ${p.name}`" :to="{ path: `/luyen-tap/part/${p.part}`, query: { test: test.slug } }">
                <small aria-hidden="true">P</small>{{ p.part }}
              </RouterLink>
            </div>
          </div>
        </div>
      </div>

      <div v-if="myAttempts.length" class="VtXzBa_attempts">
        <RouterLink v-for="a in myAttempts" :key="a.id" class="VtXzBa_attName" :to="`/ket-qua/${a.id}`">
          Lần làm {{ timeAgo(a.submitted_at!) }}
          <b class="VtXzBa_attScore">{{ a.total_score ?? `${a.correct_count}/${a.total_questions}` }}</b>
        </RouterLink>
      </div>

      <div class="VtXzBa_more">
        <details>
          <summary>Cấu trúc đề và cách tính điểm</summary>
          <div class="VtXzBa_structure">
            <div v-for="g in [{ label: 'Nghe', list: listening }, { label: 'Đọc', list: reading }].filter((x) => x.list.length)" :key="g.label">
              <strong>{{ g.label }} · {{ sum(g.list) }} câu</strong>
              <ul>
                <li v-for="p in g.list" :key="p.part"><span>Part {{ p.part }}: {{ p.name }}</span><small v-if="PACE[p.part]">{{ PACE[p.part] }}</small><b>{{ p.count }}</b></li>
              </ul>
            </div>
          </div>
          <p class="VtXzBa_pickerNote">Điểm quy đổi thang 990 là ước tính theo tỉ lệ câu đúng của từng phần Nghe và Đọc.</p>
          <ScoreAccuracy />
        </details>
        <details>
          <summary>Quy tắc phòng thi</summary>
          <ul class="VtXzBa_rules">
            <li><TmIcon :d="I.headphones" /><span>Nên dùng tai nghe để nghe rõ các câu hỏi phần Nghe.</span></li>
            <li><TmIcon :d="I.clock" /><span>Đồng hồ chạy từ lúc vào phòng thi. Hết giờ, bài tự nộp.</span></li>
            <li><TmIcon :d="I.checkCircle" /><span>Thoát giữa chừng không mất bài: đáp án lưu tạm trên trình duyệt, mở lại sẽ làm tiếp được.</span></li>
            <li><TmIcon :d="I.type" /><span>Phím tắt: A–D để chọn đáp án, ← → để chuyển câu.</span></li>
            <li><TmIcon :d="I.notebook" /><span>Câu trả lời sai được lưu vào Sổ tay để bạn luyện lại.</span></li>
          </ul>
        </details>
      </div>
    </template>
  </div>
</template>
