<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '@/api/client'
import type { Topic, Word } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'
import { getRecord, saveRecord, saveWordStatus, shuffle, speak } from '@/lib/words'
import LearnTabs from './LearnTabs.vue'
import VocabModes from './VocabModes.vue'

/**
 * Hai trò chọn nghĩa đúng (markup _4Qw3uW_* và JzzBgq_* chép từ trang Quiz gốc):
 * - Quiz 10 câu: không tính giờ, có màn kết quả và danh sách từ cần ôn.
 * - Nước rút 60s: chọn đúng càng nhiều càng tốt, sai 3 lần là hết.
 * Đáp án nhiễu là nghĩa của các từ khác. Từ trả lời sai được lưu "đang học".
 */
const route = useRoute()
const router = useRouter()
const mode = ref<'quiz' | 'sprint'>(route.query.mode === 'sprint' ? 'sprint' : 'quiz')
watch(mode, (m) => { router.replace({ query: m === 'sprint' ? { mode: m } : {} }); reset() })

const topics = ref<Topic[]>([])
const topic = ref('')
const pool = ref<Word[]>([])
const index = ref(0)
const picked = ref<string | null>(null)
const lives = ref(3)
const timeLeft = ref(60)
const state = ref<'intro' | 'play' | 'done'>('intro')
const answers = ref<{ word: Word; picked: string; ok: boolean }[]>([])
const filter = ref<'wrong' | 'right' | 'all'>('wrong')
let timer: number | undefined

const QUIZ_LEN = 10
const LABELS = ['A', 'B', 'C', 'D']
const word = computed(() => pool.value[index.value])
const record = ref(getRecord('sprint'))
const correct = computed(() => answers.value.filter((a) => a.ok).length)
const wrong = computed(() => answers.value.filter((a) => !a.ok))

/** 4 lựa chọn cho câu hiện tại: nghĩa đúng + 3 nghĩa của từ khác */
const options = computed(() => {
  if (!word.value) return []
  const others = shuffle(pool.value.filter((w) => w.id !== word.value!.id && w.meaning !== word.value!.meaning)).slice(0, 3)
  return shuffle([word.value, ...others]).map((w) => w.meaning)
})

onMounted(async () => {
  topics.value = (await api.get('/topics')).data.data
  if (mode.value === 'quiz') start()
})
onBeforeUnmount(() => clearInterval(timer))

function reset() {
  clearInterval(timer)
  state.value = 'intro'
  if (mode.value === 'quiz') start()
}

async function start(words?: Word[]) {
  if (words) pool.value = [...words, ...shuffle(pool.value).slice(0, 30)]
  else {
    const { data } = await api.get('/words/random', { params: { limit: mode.value === 'quiz' ? 40 : 100, topic: topic.value || undefined } })
    pool.value = data.data
  }
  index.value = 0
  answers.value = []
  lives.value = 3
  picked.value = null
  filter.value = 'wrong'
  state.value = 'play'
  if (mode.value === 'sprint') {
    timeLeft.value = 60
    clearInterval(timer)
    timer = window.setInterval(() => { if (--timeLeft.value <= 0) finish() }, 1000)
  }
}
watch(topic, () => { if (mode.value === 'quiz' || state.value === 'play') start() })

function choose(meaning: string) {
  if (picked.value || !word.value || state.value !== 'play') return
  picked.value = meaning
  const ok = meaning === word.value.meaning
  answers.value.push({ word: word.value, picked: meaning, ok })
  if (!ok) {
    saveWordStatus(word.value, 'learning') // sai thì đưa vào danh sách cần ôn
    if (mode.value === 'sprint' && --lives.value <= 0) return void setTimeout(finish, 600)
  }
  // Nước rút tự chuyển câu; Quiz chờ bấm "Câu tiếp" (hoặc Enter)
  if (mode.value === 'sprint') setTimeout(next, 450)
}

function next() {
  if (state.value !== 'play') return
  picked.value = null
  index.value++
  const end = mode.value === 'quiz' ? index.value >= QUIZ_LEN : index.value >= pool.value.length
  if (end) finish()
}

function finish() {
  clearInterval(timer)
  state.value = 'done'
  if (mode.value === 'sprint') { saveRecord('sprint', correct.value); record.value = getRecord('sprint') }
}

/** Trạng thái hiển thị của mỗi đáp án (CSS gốc dùng data-state: idle | correct | wrong | dim) */
function optState(m: string) {
  if (!picked.value) return 'idle'
  if (m === word.value?.meaning) return 'correct'
  if (m === picked.value) return 'wrong'
  return 'dim'
}

function onKey(e: KeyboardEvent) {
  if ((e.target as HTMLElement).tagName === 'SELECT' || state.value !== 'play') return
  if (e.key === 'Enter' && picked.value && mode.value === 'quiz') return next()
  const k = e.key.toLowerCase()
  const i = 'abcd'.includes(k) && k.length === 1 ? 'abcd'.indexOf(k) : ['1', '2', '3', '4'].indexOf(e.key)
  if (i >= 0 && options.value[i]) choose(options.value[i]!)
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))

// Màn kết quả
const pct = computed(() => (answers.value.length ? Math.round((100 * correct.value) / answers.value.length) : 0))
const tier = computed(() => (pct.value >= 80 ? { key: 'great', title: 'Rất tốt!' } : pct.value >= 50 ? { key: 'good', title: 'Khá ổn' } : { key: 'review', title: 'Cần ôn thêm' }))
const GAUGE = 2 * Math.PI * 52
const reviewList = computed(() => answers.value.filter((a) => (filter.value === 'all' ? true : filter.value === 'right' ? a.ok : !a.ok)))
const topicName = computed(() => topics.value.find((t) => t.slug === topic.value)?.name ?? 'Tất cả chủ đề')
</script>

<template>
  <LearnTabs />
  <VocabModes>
    <div class="_4Qw3uW_container" :class="{ _4Qw3uW_round: state !== 'done' }">
      <!-- ===== Kết quả Quiz 10 câu ===== -->
      <template v-if="state === 'done' && mode === 'quiz'">
        <section class="_4Qw3uW_hero animate-slide-up" :data-tier="tier.key">
          <div class="_4Qw3uW_heroTop">
            <div class="_4Qw3uW_gauge">
              <svg class="_4Qw3uW_gaugeSvg" viewBox="0 0 128 128" aria-hidden="true">
                <circle class="_4Qw3uW_gaugeTrack" cx="64" cy="64" r="52" />
                <circle class="_4Qw3uW_gaugeFill" cx="64" cy="64" r="52" :stroke-dasharray="GAUGE" :style="{ '--gauge-full': GAUGE, '--gauge-offset': GAUGE * (1 - pct / 100) }" />
              </svg>
              <div class="_4Qw3uW_gaugeLabel">
                <span class="_4Qw3uW_gaugeScore">{{ correct }}<small>/{{ answers.length }}</small></span>
                <span class="_4Qw3uW_gaugePercent">{{ pct }}%</span>
              </div>
            </div>
            <div class="_4Qw3uW_heroText">
              <p class="_4Qw3uW_eyebrow">Kết quả Quiz · {{ topicName }}</p>
              <h2 class="_4Qw3uW_heroTitle">{{ tier.title }}</h2>
              <p class="_4Qw3uW_heroFeedback">{{ wrong.length ? 'Ôn lại các từ sai bên dưới rồi làm lại để chốt trí nhớ.' : 'Bạn trả lời đúng hết, thử chủ đề khác hoặc Nước rút 60s nhé.' }}</p>
            </div>
          </div>
          <aside class="T0HsBW_note" aria-label="Góc Việt Nam · Khuê Văn Các">
            <div class="T0HsBW_print" style="background-image: url('/journey/khue-van.svg')" />
            <div>
              <small>Góc Việt Nam · Khuê Văn Các</small>
              <p><b lang="en">pavilion</b> · nhà gác</p>
              <p>Trên gác Khuê Văn ở Văn Miếu Hà Nội, những thanh gỗ tỏa quanh cửa sổ tròn gợi hình ảnh ánh sao Khuê.</p>
            </div>
          </aside>
          <dl class="_4Qw3uW_statRow">
            <div class="_4Qw3uW_stat"><dt>Đúng</dt><dd data-tone="success">{{ correct }}</dd></div>
            <div class="_4Qw3uW_stat"><dt>Sai</dt><dd data-tone="danger">{{ wrong.length }}</dd></div>
            <div class="_4Qw3uW_stat"><dt>Tỉ lệ</dt><dd data-tone="warning">{{ pct }}%</dd></div>
          </dl>
          <div class="_4Qw3uW_actions">
            <RouterLink class="_4Qw3uW_btn _4Qw3uW_btnPrimary" to="/luyen-tap/part/5"><span class="_4Qw3uW_btnLabel">Tiếp tục: Luyện Part 5</span><TmIcon :d="I.arrowRight" :size="18" /></RouterLink>
            <button v-if="wrong.length" type="button" class="_4Qw3uW_btn _4Qw3uW_btnDanger" @click="start(wrong.map((a) => a.word))"><TmIcon :d="I.rotate" :size="18" />Luyện lại {{ wrong.length }} từ sai</button>
            <RouterLink v-if="wrong.length" class="_4Qw3uW_btn _4Qw3uW_btnGhost" to="/hoc/flashcard"><TmIcon :d="I.cards" :size="18" />Ôn Flashcard {{ wrong.length }} từ sai</RouterLink>
            <button type="button" class="_4Qw3uW_btn _4Qw3uW_btnGhost" @click="start()">Luyện 10 từ mới<TmIcon :d="I.arrowRight" :size="18" /></button>
            <button type="button" class="_4Qw3uW_btn _4Qw3uW_btnGhost" @click="start(answers.map((a) => a.word))"><TmIcon :d="I.rotate" :size="18" />Làm lại bài này</button>
          </div>
        </section>
        <section class="_4Qw3uW_review" aria-labelledby="quiz-review-title">
          <div class="_4Qw3uW_reviewHead">
            <div>
              <h2 id="quiz-review-title" class="_4Qw3uW_reviewTitle">{{ wrong.length }} từ cần ôn lại</h2>
              <p class="_4Qw3uW_reviewSub">Từ sai đã được đánh dấu "đang học" để ôn lại ở Flashcard.</p>
            </div>
            <div class="_4Qw3uW_filters" role="group" aria-label="Lọc câu hỏi">
              <button type="button" class="_4Qw3uW_filterBtn" :aria-pressed="filter === 'wrong'" @click="filter = 'wrong'">Sai <span>{{ wrong.length }}</span></button>
              <button type="button" class="_4Qw3uW_filterBtn" :aria-pressed="filter === 'right'" @click="filter = 'right'">Đúng <span>{{ correct }}</span></button>
              <button type="button" class="_4Qw3uW_filterBtn" :aria-pressed="filter === 'all'" @click="filter = 'all'">Tất cả <span>{{ answers.length }}</span></button>
            </div>
          </div>
          <ul class="_4Qw3uW_reviewList">
            <li v-for="(a, i) in reviewList" :key="i" class="_4Qw3uW_reviewItem" :data-correct="a.ok">
              <div class="_4Qw3uW_reviewTop">
                <div class="_4Qw3uW_reviewWordLine">
                  <span class="_4Qw3uW_reviewWord">{{ a.word.word }}</span>
                  <span v-if="a.word.pos" class="_4Qw3uW_tag">{{ a.word.pos }}</span>
                  <span v-if="a.word.ipa" class="_4Qw3uW_reviewIpa">{{ a.word.ipa }}</span>
                  <button type="button" class="_4Qw3uW_iconBtn" :aria-label="`Phát âm ${a.word.word}`" @click="speak(a.word.word)"><TmIcon :d="I.volume" /></button>
                </div>
              </div>
              <div class="_4Qw3uW_meaning"><span class="_4Qw3uW_meaningTag" data-kind="right">Đáp án</span><span class="_4Qw3uW_meaningText">{{ a.word.meaning }}</span></div>
              <div v-if="!a.ok" class="_4Qw3uW_meaning"><span class="_4Qw3uW_meaningTag" data-kind="wrong">Bạn chọn</span><span class="_4Qw3uW_meaningText _4Qw3uW_meaningWrong">{{ a.picked }}</span></div>
              <div v-if="a.word.example" class="_4Qw3uW_extras"><p class="_4Qw3uW_example">“{{ a.word.example }}”</p></div>
            </li>
          </ul>
        </section>
      </template>

      <template v-else>
        <header class="_4Qw3uW_top">
          <div class="_4Qw3uW_topRow">
            <div class="_4Qw3uW_modeSwitch" role="tablist" aria-label="Chế độ luyện Quiz">
              <button type="button" role="tab" :aria-selected="mode === 'quiz'" class="_4Qw3uW_modeTab" :class="{ _4Qw3uW_modeTabActive: mode === 'quiz' }" @click="mode = 'quiz'"><TmIcon :d="I.target" />Quiz 10 câu</button>
              <button type="button" role="tab" :aria-selected="mode === 'sprint'" class="_4Qw3uW_modeTab" :class="{ _4Qw3uW_modeTabActive: mode === 'sprint' }" @click="mode = 'sprint'"><TmIcon :d="I.zap" />Nước rút 60s</button>
            </div>
          </div>

          <!-- Quiz 10 câu: điểm, số câu, chọn chủ đề, thanh tiến độ -->
          <template v-if="mode === 'quiz' && state === 'play'">
            <div class="_4Qw3uW_quizSettings">
              <div class="_4Qw3uW_liveStats">
                <span class="_4Qw3uW_scoreChip"><TmIcon :d="I.checkCircle" :size="14" />{{ correct }}</span>
                <span class="_4Qw3uW_counter">Câu <b>{{ Math.min(index + 1, QUIZ_LEN) }}</b>/{{ QUIZ_LEN }}</span>
              </div>
              <label class="_4Qw3uW_topicRow">
                <span class="_4Qw3uW_topicLabel"><TmIcon :d="I.target" :size="14" />Chủ đề</span>
                <span class="_4Qw3uW_selectWrap">
                  <select v-model="topic" class="_4Qw3uW_topicSelect" aria-label="Chọn chủ đề câu hỏi Quiz">
                    <option value="">Tất cả {{ topics.length }} chủ đề (ngẫu nhiên)</option>
                    <option v-for="t in topics" :key="t.slug" :value="t.slug">{{ t.name }}</option>
                  </select>
                  <TmIcon :d="I.chevronDown" class="_4Qw3uW_selectChevron" />
                </span>
              </label>
            </div>
            <div class="_4Qw3uW_steps" role="progressbar" aria-valuemin="1" :aria-valuemax="QUIZ_LEN" :aria-valuenow="index + 1">
              <span v-for="i in QUIZ_LEN" :key="i" class="_4Qw3uW_step"
                :data-status="i - 1 < answers.length ? (answers[i - 1]!.ok ? 'correct' : 'wrong') : i - 1 === index ? 'current' : 'todo'" />
            </div>
          </template>
        </header>

        <!-- Nước rút: màn chuẩn bị -->
        <section v-if="mode === 'sprint' && state !== 'play'" class="JzzBgq_readyCard" aria-labelledby="blitz-ready-title">
          <div class="JzzBgq_scenery">
            <span class="T0HsBW_art" style="background-image: url('/journey/lai-thieu.svg')" />
            <span class="T0HsBW_place"><TmIcon :d="I.map" :size="14" /> Gốm Lái Thiêu</span>
            <h2 id="blitz-ready-title" class="JzzBgq_readyTitle">{{ state === 'done' ? `${correct} từ đúng` : 'Nước rút' }}<br>{{ state === 'done' ? 'trong 60 giây' : '60 giây' }}</h2>
          </div>
          <div class="JzzBgq_readyBadge"><TmIcon :d="I.zap" /><span>{{ topicName }}</span></div>
          <p class="JzzBgq_readySub">{{ state === 'done' ? (correct >= record && correct > 0 ? 'Kỷ lục mới! Thử phá tiếp nhé.' : 'Chơi lại để phá kỷ lục của bạn.') : 'Chọn đúng thật nhiều nghĩa trước khi hết giờ. Mỗi lần chọn sai, bạn mất một mạng.' }}</p>
          <div class="JzzBgq_rulesGrid">
            <div class="JzzBgq_ruleItem"><TmIcon :d="I.clock" /><strong>60 giây</strong><span>Thời gian</span></div>
            <div class="JzzBgq_ruleItem"><TmIcon :d="I.shield" /><strong>3 mạng</strong><span>Lượt sai</span></div>
            <div class="JzzBgq_ruleItem"><TmIcon :d="I.trophy" /><strong>{{ record || '--' }}</strong><span>Kỷ lục của bạn</span></div>
          </div>
          <label class="_4Qw3uW_topicRow" style="margin-bottom: 12px">
            <span class="_4Qw3uW_topicLabel"><TmIcon :d="I.target" :size="14" />Chủ đề</span>
            <span class="_4Qw3uW_selectWrap">
              <select v-model="topic" class="_4Qw3uW_topicSelect">
                <option value="">Tất cả chủ đề</option>
                <option v-for="t in topics" :key="t.slug" :value="t.slug">{{ t.name }}</option>
              </select>
              <TmIcon :d="I.chevronDown" class="_4Qw3uW_selectChevron" />
            </span>
          </label>
          <button type="button" class="JzzBgq_startBtn" @click="start()"><TmIcon :d="I.zap" />{{ state === 'done' ? 'Chơi lại 60 giây' : 'Bắt đầu 60 giây' }}</button>
        </section>

        <!-- Nước rút: đang chơi -->
        <section v-else-if="mode === 'sprint' && word" class="JzzBgq_playWrap" aria-live="polite">
          <div class="JzzBgq_hud">
            <div class="JzzBgq_timerBadge"><TmIcon :d="I.clock" /><strong>{{ timeLeft }}s</strong></div>
            <div class="JzzBgq_lives" :aria-label="`Còn ${lives} trên 3 mạng`">
              <span v-for="i in 3" :key="i" class="JzzBgq_lifePip" :data-alive="i <= lives || undefined"><TmIcon :d="I.shield" :size="15" /></span>
            </div>
            <div class="JzzBgq_scoreHud"><span class="JzzBgq_scorePill"><TmIcon :d="I.award" :size="14" /> {{ correct }}</span></div>
          </div>
          <div class="JzzBgq_timerTrack" role="progressbar" :aria-valuenow="timeLeft" aria-valuemin="0" aria-valuemax="60">
            <div class="JzzBgq_timerFill" :style="{ width: `${(timeLeft / 60) * 100}%` }" />
          </div>
          <div class="JzzBgq_wordCard">
            <div class="JzzBgq_ribbon">
              <span class="T0HsBW_art" style="background-image: url('/journey/lai-thieu.svg')" />
              <span class="T0HsBW_place"><TmIcon :d="I.map" :size="14" /> Gốm Lái Thiêu</span>
            </div>
            <div class="JzzBgq_wordHead">
              <div>
                <h2 class="JzzBgq_wordText">{{ word.word }}</h2>
                <p class="JzzBgq_wordMeta"><span v-if="word.pos">{{ word.pos }}</span><span v-if="word.ipa">{{ word.ipa }}</span></p>
              </div>
              <button type="button" class="JzzBgq_audioBtn" aria-label="Nghe phát âm" @click="speak(word.word)"><TmIcon :d="I.volume" :size="18" /></button>
            </div>
            <div class="JzzBgq_options">
              <button v-for="(m, i) in options" :key="m" type="button" class="JzzBgq_optionBtn" :data-state="optState(m) === 'idle' || optState(m) === 'dim' ? undefined : optState(m)" @click="choose(m)">
                <span class="JzzBgq_optionKey">{{ LABELS[i] }}</span><span class="JzzBgq_optionText">{{ m }}</span>
              </button>
            </div>
          </div>
        </section>

        <!-- Quiz 10 câu: thẻ câu hỏi -->
        <section v-else-if="mode === 'quiz' && word" class="_4Qw3uW_card" :aria-label="`Từ ${word.word}`">
          <div class="_4Qw3uW_prompt">
            <span class="T0HsBW_art" style="background-image: url('/journey/khue-van.svg')" />
            <span class="T0HsBW_place"><TmIcon :d="I.map" :size="14" /> Khuê Văn Các</span>
            <div class="_4Qw3uW_wordRow">
              <h2 class="_4Qw3uW_word">{{ word.word }}</h2>
              <button type="button" class="_4Qw3uW_audioBtn" :aria-label="`Phát âm ${word.word}`" @click="speak(word.word)"><TmIcon :d="I.volume" :size="18" /></button>
            </div>
            <p v-if="word.ipa" class="_4Qw3uW_ipa">{{ word.ipa }}</p>
          </div>
          <div class="_4Qw3uW_promptTags">
            <span class="_4Qw3uW_promptLabel">Chọn nghĩa đúng</span>
            <span v-if="word.pos" class="_4Qw3uW_tag">{{ word.pos }}</span>
            <span v-if="word.band" class="_4Qw3uW_tag _4Qw3uW_tagBand">Band {{ word.band }}+</span>
          </div>
          <div class="_4Qw3uW_options" role="group" aria-label="Các đáp án">
            <button v-for="(m, i) in options" :key="m" type="button" class="_4Qw3uW_option" :data-state="optState(m)" :aria-pressed="picked === m" :disabled="!!picked" @click="choose(m)">
              <span class="_4Qw3uW_optionKey">{{ LABELS[i] }}</span><span class="_4Qw3uW_optionText">{{ m }}</span>
            </button>
          </div>
          <div class="_4Qw3uW_feedbackSlot" aria-live="polite">
            <div v-if="picked" class="_4Qw3uW_verdict" :data-correct="picked === word.meaning">
              <TmIcon :d="picked === word.meaning ? I.checkCircle : I.alertCircle" />
              <span>{{ picked === word.meaning ? 'Chính xác!' : 'Chưa đúng, từ này đã được đánh dấu để ôn lại.' }}</span>
            </div>
            <p v-else class="_4Qw3uW_keyHint">Phím tắt <kbd>A</kbd> <kbd>B</kbd> <kbd>C</kbd> <kbd>D</kbd> hoặc <kbd>1</kbd>–<kbd>4</kbd></p>
          </div>
          <div v-if="picked" class="_4Qw3uW_nextRow">
            <button type="button" class="_4Qw3uW_btn _4Qw3uW_btnPrimary" @click="next">{{ index + 1 >= QUIZ_LEN ? 'Xem kết quả' : 'Câu tiếp' }}<TmIcon :d="I.arrowRight" :size="18" /></button>
            <p class="_4Qw3uW_keyHint">Nhấn <kbd>Enter</kbd> để tiếp tục</p>
          </div>
        </section>
      </template>
    </div>
  </VocabModes>
</template>
