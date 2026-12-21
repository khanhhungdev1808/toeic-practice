<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '@/api/client'
import type { Question, QuestionDetail } from '@/api/types'
import HaLongScene from '@/components/HaLongScene.vue'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

/**
 * Trang giới thiệu (landing). Markup và class `jke6-a_*` (trang) / `wF2LAW_*` (footer)
 * chép từ trang chủ gốc, nội dung viết lại cho dự án: bỏ các phần chỉ trang gốc có
 * (gói Pro, cộng đồng, gia sư AI, đăng nhập Google, vé sưu tầm).
 */
const auth = useAuthStore()
const router = useRouter()

/* ---------- Số liệu thật cho dải "học liệu" ---------- */
const stats = ref({ tests: 0, words: 0, topics: 0, questions: 0 })
const fmt = (n: number) => n.toLocaleString('vi-VN')

/* ---------- Thẻ làm thử 1 câu Part 5 ---------- */
const demo = ref<Question | null>(null)
const picked = ref<string | null>(null)
const detail = ref<QuestionDetail | null>(null)
const correct = ref(false)

/** Tách câu hỏi quanh chỗ trống "____" để bọc chỗ trống bằng span.jke6-a_blank */
const stemParts = computed(() => (demo.value?.stem ?? '').split(/_{2,}|-{3,}|\(\s*\)/))

async function choose(label: string) {
  if (!demo.value || picked.value) return
  picked.value = label
  try {
    const { data } = await api.post('/practice/check', { question_id: demo.value.id, selected: label })
    detail.value = data.question
    correct.value = data.correct
  } catch {
    picked.value = null
  }
}

/** data-result của từng nút sau khi chấm: đúng / sai (nút đã chọn) / còn lại */
function result(label: string) {
  if (!detail.value) return undefined
  if (label === detail.value.answer) return 'correct'
  return label === picked.value ? 'wrong' : 'other'
}

const answerText = computed(() => detail.value?.choices.find((c) => c.label === detail.value?.answer)?.text ?? '')

onMounted(async () => {
  // Tải song song; API chưa chạy thì trang vẫn hiện, chỉ thiếu số liệu và câu thử
  const [tests, topics, questions, daily] = await Promise.allSettled([
    api.get('/tests'), api.get('/topics'), api.get('/questions', { params: { per_page: 1 } }), api.get('/practice/daily'),
  ])
  if (tests.status === 'fulfilled') stats.value.tests = tests.value.data.data.length
  if (topics.status === 'fulfilled') {
    const list = topics.value.data.data as { words_count: number }[]
    stats.value.topics = list.length
    stats.value.words = list.reduce((s, t) => s + t.words_count, 0)
  }
  if (questions.status === 'fulfilled') stats.value.questions = questions.value.data.meta.total
  if (daily.status === 'fulfilled') demo.value = daily.value.data.data[0] ?? null
})

/* ---------- Bưu thiếp lật được ---------- */
const postcards = [
  { place: 'Hội An', img: '/journey/hoi-an.svg', word: 'lantern', meaning: 'đèn lồng', en: 'The hotel lobby is decorated with paper lanterns.', vi: 'Sảnh khách sạn được trang trí bằng đèn lồng giấy.' },
  { place: 'Đà Lạt', img: '/journey/da-lat.svg', word: 'reservation', meaning: 'sự đặt chỗ', en: 'Please confirm your reservation by Friday.', vi: 'Vui lòng xác nhận việc đặt chỗ trước thứ Sáu.' },
  { place: 'Hải Phòng', img: '/journey/hai-phong.svg', word: 'shipment', meaning: 'lô hàng', en: 'The shipment will arrive at the port on Monday.', vi: 'Lô hàng sẽ đến cảng vào thứ Hai.' },
]
const flipped = ref<boolean[]>(postcards.map(() => false))

/* ---------- Bảng lộ trình: điểm hiện tại, mục tiêu, số ngày ---------- */
const current = ref(450)
const goal = ref(650)
const days = ref(60)
const gap = computed(() => Math.max(0, goal.value - current.value))
const weeks = computed(() => (days.value / 7).toLocaleString('vi-VN', { maximumFractionDigits: 1 }))

interface TargetSplit { target: number; correct_per_skill: number; total_correct: number; percent: number; listening: number; reading: number }
const target = ref<TargetSplit | null>(null)

// Số câu đúng cần có lấy từ API (/score/target) để dùng chung bảng quy đổi với phần chấm bài.
// Chờ 250ms sau lần kéo cuối rồi mới gọi, tránh bắn hàng chục request khi kéo thanh trượt.
let timer: ReturnType<typeof setTimeout> | undefined
watch(goal, (score) => {
  clearTimeout(timer)
  timer = setTimeout(async () => {
    try {
      target.value = (await api.get('/score/target', { params: { score } })).data.data
    } catch { /* bỏ qua: phần ước tính sẽ ẩn */ }
  }, 250)
}, { immediate: true })

const verdict = computed(() => {
  if (gap.value === 0) return 'Bạn đã ở mức mục tiêu: dùng thời gian còn lại để giữ phong độ bằng đề thi thử.'
  const perWeek = gap.value / (days.value / 7)
  if (perWeek > 60) return 'Khoảng cách khá xa so với thời gian còn lại. Cân nhắc lùi ngày thi hoặc học dày hơn mỗi ngày.'
  if (perWeek > 30) return 'Làm được nếu học đều mỗi ngày và chữa kỹ câu sai.'
  return 'Thời gian khá thoải mái: mỗi ngày một lượt luyện ngắn là đủ giữ nhịp.'
})

const focus = computed(() => {
  const g = goal.value
  if (g < 500) return ['Part 1, 2 và 5', 'Nắm chắc từ loại, thì động từ và câu hỏi Wh- là đủ phần lớn số câu.']
  if (g < 700) return ['Part 1, 2, 5, câu hỏi chi tiết ở Part 3/4, Part 6 và bài đọc đơn Part 7', 'Chưa cần mọi câu suy luận khó. Nghe đúng chi tiết và đọc kịp bài đơn là đủ.']
  if (g < 850) return ['thêm câu suy luận Part 3/4 và bài đọc kép Part 7', 'Cần giữ tốc độ đọc để còn thời gian cho đoạn kép, đoạn ba.']
  return ['toàn bộ 7 Part, nhất là Part 7 đoạn ba và câu hàm ý Part 3/4', 'Ở mức này mỗi câu sai đều đáng kể: luyện đề đủ 200 câu và chữa kỹ.']
})

/* ---------- Khu xem trước các không gian trong app ---------- */
type Space = 'learn' | 'practice' | 'exam' | 'notebook' | 'progress'
const space = ref<Space>('learn')
const spaces: { key: Space; label: string; icon: string }[] = [
  { key: 'learn', label: 'Học', icon: I.bookOpen },
  { key: 'practice', label: 'Luyện tập', icon: I.target },
  { key: 'exam', label: 'Đề thi', icon: I.fileText },
  { key: 'notebook', label: 'Sổ tay', icon: I.notebook },
  { key: 'progress', label: 'Tiến độ', icon: I.trophy },
]
const partNames = ['Mô tả tranh', 'Hỏi – Đáp', 'Hội thoại', 'Bài nói', 'Hoàn thành câu', 'Hoàn thành đoạn', 'Đọc hiểu']

/* ---------- FAQ ---------- */
const faqs = computed(() => [
  { q: 'Có mất phí không?', a: 'Không. Đây là dự án tự học chạy trên máy của bạn: học bài, luyện 7 Part, ôn từ vựng và làm đề đều miễn phí.' },
  { q: 'Tôi chưa biết điểm hiện tại thì sao?', a: 'Bắt đầu với 5 câu Part 5 không cần đăng nhập để làm quen. Sau đó làm một đề thi thử để có điểm ước tính cho từng kỹ năng.' },
  { q: 'Mỗi mức điểm TOEIC cần đúng bao nhiêu câu?', a: 'Dùng bảng Lộ trình ở trên: kéo điểm mục tiêu để xem số câu đúng ước tính cho Nghe và Đọc. Đây là ước tính theo bảng quy đổi của app, mỗi kỳ thi thật được quy đổi riêng.' },
  { q: 'Không đăng nhập có học được không?', a: 'Được. Bạn có thể xem bài học, từ vựng, luyện tập và đề thi. Đăng nhập để lưu kết quả, sổ tay và theo dõi tiến độ.' },
  { q: 'Có chế độ tối và chỉnh cỡ chữ không?', a: 'Có. Bấm nút bánh răng ở góc dưới thanh bên trái để đổi sáng/tối, màu chủ đề và cỡ chữ.' },
  { q: 'Đề và điểm chấm có phải chính thức của ETS không?', a: 'Không. Đề là học liệu luyện tập theo cấu trúc TOEIC, điểm là ước tính. TOEIC Practice không liên kết với ETS.' },
])
</script>

<template>
  <main>
    <div class="jke6-a_container">
      <nav class="jke6-a_navbar" aria-label="Điều hướng trang giới thiệu">
        <div class="jke6-a_navInner">
          <RouterLink to="/" class="jke6-a_brand" aria-label="TOEIC Practice">
            <LogoMark :size="34" />
            <span>TOEIC <small>Practice</small></span>
          </RouterLink>
          <div class="jke6-a_navLinks">
            <a href="#how-it-works">Cách học</a>
            <a href="#passport-heading">Bưu thiếp</a>
            <a href="#calc">Lộ trình</a>
            <a href="#studio">Không gian</a>
            <a href="#faq">Hỏi đáp</a>
          </div>
          <RouterLink v-if="auth.isLoggedIn" to="/hom-nay" class="jke6-a_navLogin">Vào học <TmIcon :d="I.arrowRight" /></RouterLink>
          <RouterLink v-else to="/login" class="jke6-a_navLogin" aria-label="Đăng ký / Đăng nhập"><span>Đăng ký / </span>Đăng nhập <TmIcon :d="I.arrowRight" /></RouterLink>
        </div>
      </nav>

      <div class="jke6-a_main">
        <!-- Hero: chữ và câu thử bên trái, cảnh Hạ Long động bên phải -->
        <section class="jke6-a_hero" aria-labelledby="landing-title">
          <div class="jke6-a_heroCopy">
            <h1 id="landing-title">
              <span class="jke6-a_heroKicker"><TmIcon :d="I.compass" /> Luyện thi TOEIC online miễn phí</span>Học TOEIC.<br />
              <span class="jke6-a_headline">Đi khắp <em>Việt Nam.</em></span>
            </h1>
            <p class="jke6-a_heroAssurance"><TmIcon :d="I.clock" /> 5 phút · Part 5 · Không cần đăng nhập</p>

            <div id="try-demo" class="jke6-a_demoFrame">
              <div class="jke6-a_demoTop">
                <span>Câu 1/5 · Part 5</span>
                <span class="jke6-a_stamp" aria-hidden="true" />
              </div>
              <div class="jke6-a_demoBody">
                <template v-if="demo">
                  <p class="jke6-a_demoQuestion" lang="en">
                    <template v-for="(part, i) in stemParts" :key="i">{{ part }}<span v-if="i < stemParts.length - 1" class="jke6-a_blank">{{ detail ? answerText : '____' }}</span></template>
                  </p>
                  <div class="jke6-a_demoOptions" role="group" aria-label="Chọn từ điền vào chỗ trống">
                    <button v-for="c in demo.choices" :key="c.label" type="button" class="jke6-a_demoOption"
                      :disabled="!!picked" :data-result="result(c.label)" @click="choose(c.label)">
                      <span class="jke6-a_optionKey">{{ c.label }}</span>
                      <span lang="en">{{ c.text }}</span>
                      <TmIcon v-if="result(c.label) === 'correct'" :d="I.check" />
                      <TmIcon v-else-if="result(c.label) === 'wrong'" :d="I.x" />
                    </button>
                  </div>
                </template>
                <div v-if="detail" class="jke6-a_demoExplanation" aria-live="polite">
                  <strong>{{ correct ? 'Đúng rồi!' : 'Chưa đúng.' }} {{ detail.answer }}. {{ answerText }}</strong>
                  <RouterLink class="jke6-a_glowBtn" to="/try">Tiếp tục câu 2 <TmIcon :d="I.arrowRight" /></RouterLink>
                  <details v-if="detail.explanation || detail.translation">
                    <summary>Xem lời giải</summary>
                    <div class="IDeLyq_insight">
                      <div v-if="detail.explanation" class="IDeLyq_reason">
                        <strong class="IDeLyq_label">Vì sao chọn {{ detail.answer }}?</strong>
                        <div style="white-space: pre-line">{{ detail.explanation }}</div>
                      </div>
                      <div v-if="detail.translation" class="IDeLyq_reason">
                        <strong class="IDeLyq_label">Dịch nghĩa</strong>
                        <div>{{ detail.translation }}</div>
                      </div>
                    </div>
                  </details>
                </div>
                <p v-if="!demo" class="jke6-a_demoQuestion">Chưa tải được câu hỏi. Hãy kiểm tra backend đang chạy.</p>
              </div>
            </div>
            <RouterLink class="jke6-a_stampTeaser" to="/luyen-tap"><TmIcon :d="I.flag" />Luyện riêng từng Part, 1 đến 7 <TmIcon :d="I.arrowRight" /></RouterLink>
          </div>
          <HaLongScene />
        </section>

        <section class="jke6-a_proofStrip" aria-label="Học liệu để luyện tới ngày thi">
          <div><strong>{{ fmt(stats.tests) }}</strong><span>đề thi thử</span><small>Có đồng hồ và lời giải</small></div>
          <div><strong>{{ fmt(stats.words) }}</strong><span>từ vựng TOEIC</span><small>{{ stats.topics }} chủ đề, có ví dụ</small></div>
          <div><strong>{{ fmt(stats.questions) }}</strong><span>câu hỏi luyện tập</span><small>Giải thích tiếng Việt</small></div>
          <div><strong>7 Part</strong><span>một vòng học liền mạch</span><small>Học, luyện, chữa và ôn</small></div>
        </section>

        <section id="how-it-works" class="jke6-a_section jke6-a_sample" aria-labelledby="loop-title">
          <div>
            <span class="jke6-a_eyebrow"><TmIcon :d="I.sparkles" /> Cách học</span>
            <h2 id="loop-title">Sai ở đâu,<br />hiểu ngay ở đó.</h2>
            <ol class="jke6-a_learningLoop">
              <li><strong>Thử một câu Part 5</strong><p>Chọn đáp án để xem đáp án đúng, lời giải và dịch nghĩa ngay lập tức.</p></li>
              <li><strong>Luyện theo Part và dạng câu</strong><p>Câu sai được gom lại để ôn đúng chỗ còn yếu, không phải làm lại từ đầu.</p></li>
              <li><strong>Làm đề, xem tiến độ</strong><p>Thi thử có đồng hồ, xem điểm ước tính và theo dõi nhịp học qua từng tuần.</p></li>
            </ol>
          </div>
        </section>

        <section class="jke6-a_section jke6-a_passport" aria-labelledby="passport-heading">
          <div>
            <span class="jke6-a_eyebrow"><TmIcon :d="I.mapPin" /> Bưu thiếp từ vựng</span>
            <h2 id="passport-heading">Mỗi trạm, một từ mới.</h2>
            <p>Lật bưu thiếp để học một từ. Từ vựng được chia theo chủ đề, có nghĩa, ví dụ và phát âm để ôn mỗi ngày.</p>
            <RouterLink class="jke6-a_textLink" to="/tu-vung">Xem các chủ đề từ vựng <TmIcon :d="I.arrowRight" /></RouterLink>
          </div>
          <div class="jke6-a_cards">
            <button v-for="(p, i) in postcards" :key="p.word" type="button" class="jke6-a_postcard"
              :aria-pressed="flipped[i]" :aria-label="`Lật bưu thiếp ${p.place}`" @click="flipped[i] = !flipped[i]">
              <span class="jke6-a_paper">
                <span class="jke6-a_front" :aria-hidden="flipped[i]">
                  <span class="jke6-a_picture" :style="{ backgroundImage: `url('${p.img}')` }" />
                  <span class="jke6-a_postTitle"><strong>{{ p.place }}</strong><TmIcon :d="I.rotate" /></span>
                  <span class="jke6-a_postNumber">0{{ i + 1 }} · <span lang="en">{{ p.word }}</span></span>
                </span>
                <span class="jke6-a_back" :aria-hidden="!flipped[i]">
                  <strong lang="en">{{ p.word }}</strong>
                  <b>{{ p.meaning }}</b>
                  <span lang="en">{{ p.en }}</span>
                  <span>{{ p.vi }}</span>
                </span>
              </span>
            </button>
          </div>
        </section>

        <section class="jke6-a_section jke6-a_planSection" aria-labelledby="plan-title">
          <div class="jke6-a_planCopy">
            <span class="jke6-a_smallTag"><TmIcon :d="I.calendar" /> Lên kế hoạch</span>
            <h2 id="plan-title">Mỗi ngày học gì để đạt điểm bạn muốn?</h2>
            <p>Chọn điểm hiện tại, điểm đích và số ngày còn lại để xem cần đúng khoảng bao nhiêu câu và nên tập trung Part nào trước.</p>
            <ul class="jke6-a_planBenefits">
              <li><TmIcon :d="I.check" /> Tính theo cùng bảng quy đổi với phần chấm đề</li>
              <li><TmIcon :d="I.check" /> Gợi ý Part nên chắc trước theo mục tiêu</li>
              <li><TmIcon :d="I.check" /> Kéo lại bất cứ lúc nào khi lịch thay đổi</li>
            </ul>
            <p class="jke6-a_planDisclaimer">Lộ trình hỗ trợ việc tự học. Kết quả phụ thuộc vào điểm xuất phát, cách học và mức độ luyện tập của mỗi người.</p>
          </div>

          <div id="calc" class="jke6-a_calc">
            <div class="jke6-a_calcHead">
              <span class="jke6-a_calcLive">Mục tiêu của bạn</span>
              <span class="jke6-a_calcTag">Miễn phí</span>
            </div>
            <label class="jke6-a_slider">
              <span class="jke6-a_sliderRow"><span>Điểm hiện tại (ước chừng)</span><b>{{ current }}</b></span>
              <input v-model.number="current" type="range" min="200" max="900" step="5" />
            </label>
            <label class="jke6-a_slider">
              <span class="jke6-a_sliderRow"><span>Điểm mục tiêu</span><b>{{ goal }}</b></span>
              <input v-model.number="goal" type="range" min="300" max="990" step="5" />
            </label>
            <label class="jke6-a_slider">
              <span class="jke6-a_sliderRow"><span>Số ngày tới ngày thi</span><b>{{ days }} ngày</b></span>
              <input v-model.number="days" type="range" min="7" max="180" step="1" />
            </label>
            <div class="jke6-a_calcResult">
              <div class="jke6-a_resultNums">
                <div><b>{{ gap }}</b><small>điểm cách mục tiêu</small></div>
                <div><b>{{ weeks }}</b><small>tuần tới ngày thi</small></div>
              </div>
              <p class="jke6-a_verdict" aria-live="polite">{{ verdict }}</p>
              <p class="jke6-a_targetWhy">Đây là thông tin bạn tự nhập, chưa phải kết quả đo năng lực hay dự báo điểm thi.</p>
            </div>
            <div v-if="target" class="jke6-a_targetResult">
              <p class="jke6-a_targetHeadline" aria-live="polite">
                Ước tính cho mục tiêu {{ target.target }}: khoảng <b>{{ target.total_correct }}/200</b> câu đúng ({{ target.percent }}%)
              </p>
              <div class="jke6-a_targetSplit">
                <div><b>{{ target.correct_per_skill }}/100</b><small>câu Nghe, khoảng {{ target.listening }} điểm</small></div>
                <div><b>{{ target.correct_per_skill }}/100</b><small>câu Đọc, khoảng {{ target.reading }} điểm</small></div>
              </div>
              <p class="jke6-a_targetFocus"><span>Nên chắc trước:</span> {{ focus[0] }}. <span class="jke6-a_targetWhy">{{ focus[1] }}</span></p>
            </div>
            <div class="jke6-a_calcActions">
              <RouterLink class="jke6-a_glowBtn jke6-a_calcCta" :to="auth.isLoggedIn ? '/luyen-tap' : '/register'">
                {{ auth.isLoggedIn ? 'Bắt đầu luyện' : 'Tạo tài khoản để lưu tiến độ' }} <TmIcon :d="I.arrowRight" />
              </RouterLink>
            </div>
            <details class="jke6-a_calcNote">
              <summary>Cách tính và độ chính xác</summary>
              <p>Khoảng cách điểm là mục tiêu trừ mức hiện tại bạn tự ước lượng; số tuần là số ngày chia cho 7. Số câu đúng là một phương án chia đều giữa Nghe và Đọc theo bảng quy đổi của app, không phải cách duy nhất để đạt mục tiêu.</p>
            </details>
          </div>
        </section>

        <section id="studio" class="jke6-a_section" aria-labelledby="spaces-title">
          <div class="jke6-a_sectionHead">
            <h2 id="spaces-title">Từ bài học đến phòng thi</h2>
            <p>Chọn một mục để xem trước cách học, luyện đề và theo dõi tiến độ.</p>
          </div>
          <div class="jke6-a_explorer">
            <div class="jke6-a_spaceTabs" role="group" aria-label="Khám phá các không gian trong app">
              <button v-for="s in spaces" :key="s.key" type="button" :aria-pressed="space === s.key" :aria-controls="`space-${s.key}`" @click="space = s.key">
                <TmIcon :d="s.icon" /><span>{{ s.label }}</span>
              </button>
            </div>

            <div v-show="space === 'learn'" id="space-learn" class="jke6-a_spacePanel" role="region" aria-label="Học">
              <div class="jke6-a_spaceCopy">
                <h3>Hiểu cách làm, rồi mới làm nhiều.</h3>
                <p>Bài học theo từng Part, ngữ pháp và mẹo thi viết bằng tiếng Việt. Từ vựng học bằng flashcard, quiz và trò bắn từ.</p>
                <ul>
                  <li><TmIcon :d="I.check" />Bài học cho đủ Part 1–7</li>
                  <li><TmIcon :d="I.check" />Giải thích tiếng Việt, có ví dụ</li>
                  <li><TmIcon :d="I.check" />Từ vựng theo chủ đề, có phát âm</li>
                </ul>
                <RouterLink class="jke6-a_textLink" to="/hoc/bai-hoc">Xem các bài học <TmIcon :d="I.arrowRight" /></RouterLink>
                <small class="jke6-a_accessNote">Có thể xem mà không đăng nhập</small>
              </div>
              <div class="jke6-a_spacePreview">
                <div class="jke6-a_previewBar"><span>TOEIC Practice</span><span>Minh hoạ giao diện</span></div>
                <div>
                  <span class="jke6-a_smallTag">Part 1 · Mô tả tranh</span>
                  <h4>Nhìn trước: ai, làm gì, ở đâu</h4>
                  <p>Chọn 2–3 từ khóa từ ảnh. Đừng cố nhớ hết chi tiết.</p>
                  <div class="jke6-a_wordMap"><span>Chủ thể</span><TmIcon :d="I.arrowRight" /><span>Hành động</span><TmIcon :d="I.arrowRight" /><span>Vị trí</span></div>
                  <div class="jke6-a_previewNote"><TmIcon :d="I.sparkle" /><span>So sánh ví dụ. Tự trả lời. Xem vì sao đúng.</span></div>
                  <div class="jke6-a_lessonSteps"><span>Hiểu cách làm</span><span>Tự kiểm tra</span><span>Thực hành</span></div>
                </div>
              </div>
            </div>

            <div v-show="space === 'practice'" id="space-practice" class="jke6-a_spacePanel" role="region" aria-label="Luyện tập">
              <div class="jke6-a_spaceCopy">
                <h3>Luyện vào đúng phần bạn đang vướng.</h3>
                <p>Chọn Part, chọn dạng câu rồi bắt đầu một lượt ngắn. Sau khi chữa lỗi, thử câu mới để kiểm tra khả năng tự làm.</p>
                <ul>
                  <li><TmIcon :d="I.check" />Luyện riêng cả 7 Part</li>
                  <li><TmIcon :d="I.check" />Nghe lại, xem lời thoại và dịch nghĩa</li>
                  <li><TmIcon :d="I.check" />Ngân hàng câu Part 5 theo dạng</li>
                </ul>
                <RouterLink class="jke6-a_textLink" to="/luyen-tap">Chọn phần luyện tập <TmIcon :d="I.arrowRight" /></RouterLink>
                <small class="jke6-a_accessNote">Đăng nhập để lưu kết quả</small>
              </div>
              <div class="jke6-a_spacePreview">
                <div class="jke6-a_previewBar"><span>TOEIC Practice</span><span>Minh hoạ giao diện</span></div>
                <div>
                  <h4>Bạn muốn luyện phần nào?</h4>
                  <div class="jke6-a_partGrid">
                    <div v-for="(name, i) in partNames" :key="name" :data-highlight="i === 4"><b>{{ i + 1 }}</b><span>{{ name }}</span></div>
                  </div>
                  <div class="jke6-a_previewNote"><TmIcon :d="I.target" /><span>Part 5 / Từ loại <small>Chọn dạng cần luyện, bắt đầu một lượt ngắn.</small></span></div>
                </div>
              </div>
            </div>

            <div v-show="space === 'exam'" id="space-exam" class="jke6-a_spacePanel" role="region" aria-label="Đề thi">
              <div class="jke6-a_spaceCopy">
                <h3>Tập làm đề. Học được từ kết quả.</h3>
                <p>Luyện sức bền với đề đủ cấu trúc, có đồng hồ. Sau bài thi, xem điểm ước tính, câu sai và kết quả theo từng Part.</p>
                <ul>
                  <li><TmIcon :d="I.check" />Đồng hồ và phiếu đáp án</li>
                  <li><TmIcon :d="I.check" />Đánh dấu câu phân vân để xem lại</li>
                  <li><TmIcon :d="I.check" />Lời giải tiếng Việt và tổng kết theo Part</li>
                </ul>
                <RouterLink class="jke6-a_textLink" to="/de-thi">Xem kho đề thi thử <TmIcon :d="I.arrowRight" /></RouterLink>
                <small class="jke6-a_accessNote">Đăng nhập để làm bài và lưu kết quả</small>
              </div>
              <div class="jke6-a_spacePreview">
                <div class="jke6-a_previewBar"><span>TOEIC Practice</span><span>Minh hoạ giao diện</span></div>
                <div>
                  <div class="jke6-a_examTitle"><h4>Buổi thi thử của bạn</h4><span><TmIcon :d="I.clock" /> 120 phút</span></div>
                  <div class="jke6-a_examSections">
                    <span><b>Nghe</b><small>100 câu · 45 phút</small></span>
                    <span><b>Đọc</b><small>100 câu · 75 phút</small></span>
                  </div>
                  <div class="jke6-a_answerSheet" aria-label="Minh hoạ phiếu đáp án">
                    <div v-for="n in 3" :key="n"><b>{{ n }}</b><span v-for="l in ['A', 'B', 'C', 'D']" :key="l">{{ l }}</span></div>
                  </div>
                  <p class="jke6-a_previewCaption">Làm bài có nhịp. Chữa bài có căn cứ.</p>
                </div>
              </div>
            </div>

            <div v-show="space === 'notebook'" id="space-notebook" class="jke6-a_spacePanel" role="region" aria-label="Sổ tay">
              <div class="jke6-a_spaceCopy">
                <h3>Những gì chưa chắc, có một chỗ để ôn.</h3>
                <p>Câu sai và từ cần ôn được gom về Sổ tay. Quay lại đúng câu cần sửa thay vì làm lại cả đề.</p>
                <ul>
                  <li><TmIcon :d="I.check" />Làm lại câu sai theo Part</li>
                  <li><TmIcon :d="I.check" />Ôn từ chưa thuộc bằng flashcard</li>
                  <li><TmIcon :d="I.check" />Xem lại lời giải bất cứ lúc nào</li>
                </ul>
                <RouterLink class="jke6-a_textLink" to="/hoc/so-tay">Mở Sổ tay học tập <TmIcon :d="I.arrowRight" /></RouterLink>
                <small class="jke6-a_accessNote">Cần đăng nhập để lưu dữ liệu cá nhân</small>
              </div>
              <div class="jke6-a_spacePreview">
                <div class="jke6-a_previewBar"><span>TOEIC Practice</span><span>Minh hoạ giao diện</span></div>
                <div class="jke6-a_notebookIllustration">
                  <div class="jke6-a_notebookTabs"><span>Từ đã lưu</span><span>Câu sai</span><span>Ghi chú</span></div>
                  <h4 lang="en">carefully <small>/ˈker.fəl.i/</small></h4>
                  <p>một cách cẩn thận · trạng từ</p>
                  <blockquote lang="en">The team reviewed the results <mark>carefully</mark>.</blockquote>
                  <div class="jke6-a_previewNote"><TmIcon :d="I.notebook" /><span>Ghi chú của bạn <small>Sau động từ, tìm từ mô tả cách hành động diễn ra.</small></span></div>
                </div>
              </div>
            </div>

            <div v-show="space === 'progress'" id="space-progress" class="jke6-a_spacePanel" role="region" aria-label="Tiến độ">
              <div class="jke6-a_spaceCopy">
                <h3>Nhìn rõ phần đã chắc, phần cần học tiếp.</h3>
                <p>Xem tỉ lệ đúng theo Part, chuỗi ngày học và lịch sử thi thử. Dùng chính dữ liệu của bạn để điều chỉnh buổi học tiếp theo.</p>
                <ul>
                  <li><TmIcon :d="I.check" />Tỉ lệ đúng theo từng Part</li>
                  <li><TmIcon :d="I.check" />Theo dõi nhịp học qua từng tuần</li>
                  <li><TmIcon :d="I.check" />Lịch sử điểm các lần thi thử</li>
                </ul>
                <RouterLink class="jke6-a_textLink" to="/tien-do">Xem không gian Tiến độ <TmIcon :d="I.arrowRight" /></RouterLink>
                <small class="jke6-a_accessNote">Cần đăng nhập; số liệu từ quá trình học của bạn</small>
              </div>
              <div class="jke6-a_spacePreview">
                <div class="jke6-a_previewBar"><span>TOEIC Practice</span><span>Minh hoạ giao diện</span></div>
                <div class="jke6-a_progressIllustration">
                  <h4>Từ “đã học” đến “tự làm được”</h4>
                  <ol>
                    <li><span>1</span><div><strong>Đã học</strong><p>Hiểu quy tắc qua bài học</p></div></li>
                    <li><span>2</span><div><strong>Đang củng cố</strong><p>Luyện và sửa lỗi đã gặp</p></div></li>
                    <li><span>3</span><div><strong>Đã kiểm chứng</strong><p>Tự làm đúng trên câu hỏi mới</p></div></li>
                  </ol>
                  <p class="jke6-a_previewCaption">Tiến độ có căn cứ, không chỉ là số bài đã mở.</p>
                </div>
              </div>
            </div>
          </div>
          <div class="jke6-a_appearanceNote">
            <p>Học theo cách bạn thấy thoải mái: sáng hoặc tối, màu chủ đề và cỡ chữ phù hợp, dùng trên điện thoại lẫn máy tính.</p>
          </div>
        </section>

        <section id="faq" class="jke6-a_section jke6-a_faqSection" aria-labelledby="faq-title">
          <div>
            <h2 id="faq-title">Trước khi<br />bạn bắt đầu.</h2>
            <p>Những điều cần biết về dùng thử, điểm ước tính và dữ liệu học tập.</p>
          </div>
          <div class="jke6-a_faq">
            <details v-for="f in faqs" :key="f.q"><summary>{{ f.q }}</summary><p>{{ f.a }}</p></details>
          </div>
        </section>

        <section class="jke6-a_finalCta">
          <div>
            <h2>Bưu thiếp Hạ Long đầu tiên của bạn</h2>
            <p>Làm 5 câu Part 5, xem lại lời giải rồi chọn phần muốn luyện tiếp.</p>
          </div>
          <div class="jke6-a_finalActions">
            <RouterLink class="jke6-a_glowBtn" to="/try">Thử 5 câu miễn phí <TmIcon :d="I.arrowRight" /></RouterLink>
            <button type="button" class="jke6-a_guestLink" @click="router.push('/hom-nay')">Hoặc vào học ngay, không cần tài khoản</button>
          </div>
        </section>
      </div>

      <footer class="wF2LAW_footer">
        <div class="wF2LAW_footerInner">
          <div class="wF2LAW_footerBrand">
            <RouterLink class="wF2LAW_brandLink" to="/"><LogoMark :size="30" /><span>TOEIC Practice</span></RouterLink>
            <p class="wF2LAW_brandDesc">Dự án tự học luyện thi TOEIC Listening &amp; Reading: bài học, luyện tập theo Part, đề thi thử và theo dõi tiến độ. Không liên kết với ETS.</p>
            <div class="wF2LAW_legalRow">
              <RouterLink to="/login">Đăng nhập</RouterLink>
              <RouterLink to="/register">Đăng ký</RouterLink>
            </div>
          </div>
          <div class="wF2LAW_footerCols">
            <div class="wF2LAW_footerCol">
              <h3>Đề thi &amp; Luyện tập</h3>
              <ul>
                <li><RouterLink to="/de-thi">Kho đề thi thử</RouterLink></li>
                <li><RouterLink to="/luyen-tap">Luyện theo 7 Part</RouterLink></li>
                <li><RouterLink to="/ngan-hang">Ngân hàng câu Part 5</RouterLink></li>
                <li><RouterLink to="/try">Làm thử 5 câu</RouterLink></li>
              </ul>
            </div>
            <div class="wF2LAW_footerCol">
              <h3>Học</h3>
              <ul>
                <li><RouterLink to="/hoc/bai-hoc">Bài học theo Part</RouterLink></li>
                <li><RouterLink to="/hoc/ngu-phap">Ngữ pháp</RouterLink></li>
                <li><RouterLink to="/hoc/meo-thi">Mẹo thi</RouterLink></li>
                <li><RouterLink to="/hoc/so-tay">Sổ tay</RouterLink></li>
              </ul>
            </div>
            <div class="wF2LAW_footerCol">
              <h3>Từ vựng</h3>
              <ul>
                <li><RouterLink to="/tu-vung">Chủ đề từ vựng</RouterLink></li>
                <li><RouterLink to="/hoc/flashcard">Flashcard</RouterLink></li>
                <li><RouterLink to="/hoc/quiz">Quiz từ vựng</RouterLink></li>
                <li><RouterLink to="/hoc/tra-tu">Thư viện từ</RouterLink></li>
              </ul>
            </div>
            <div class="wF2LAW_footerCol">
              <h3>Cá nhân</h3>
              <ul>
                <li><RouterLink to="/hom-nay">Hôm nay</RouterLink></li>
                <li><RouterLink to="/tien-do">Tiến độ</RouterLink></li>
                <li><RouterLink to="/tai-khoan">Tài khoản</RouterLink></li>
              </ul>
            </div>
          </div>
        </div>
        <div class="wF2LAW_footerBottom">
          <p>© {{ new Date().getFullYear() }} TOEIC Practice · dự án học tập chạy local</p>
          <p>Luyện thi TOEIC Listening &amp; Reading cho người Việt</p>
        </div>
      </footer>
    </div>
  </main>
</template>
