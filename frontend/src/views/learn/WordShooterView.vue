<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { api } from '@/api/client'
import type { Topic, Word } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useFocusMode } from '@/composables/useFocusMode'
import { I } from '@/lib/tmIcons'
import { getRecord, saveRecord, saveWordStatus, shuffle, speak } from '@/lib/words'
import LearnTabs from './LearnTabs.vue'
import VocabModes from './VocabModes.vue'

/**
 * Trò "Bắn từ vựng" (markup sHWz_q_* chép từ trang gốc, nền phố Hội An đêm nằm trong CSS gốc).
 * - Nhiều thẻ nghĩa tiếng Việt rơi cùng lúc. Gõ chữ đầu là "khoá" vào thẻ khớp, gõ đủ từ là bắn hạ.
 * - Mỗi mốc có 6 từ, qua mốc thì thẻ rơi nhanh hơn. Sau mốc 10 là chơi vô tận.
 * - Thẻ chạm vạch sáng thì mất 1 mạng, từ đó được lưu "đang học" để ôn lại.
 * Vòng lặp dùng requestAnimationFrame, toạ độ tính bằng px theo kích thước sân chơi.
 */
interface Card { id: number; word: Word; x: number; y: number; typed: number; hints: number; wrong: boolean }

const topics = ref<Topic[]>([])
const topic = ref('')
const mode = ref<'recall' | 'copy'>('recall')
const state = ref<'intro' | 'play' | 'done'>('intro')
const paused = ref(false)
const sound = ref(true)

const pool = ref<Word[]>([])
const cards = ref<Card[]>([])
const lockedId = ref<number | null>(null)
const score = ref(0)
const kills = ref(0)
const lives = ref(3)
const wave = ref(1)
const waveKills = ref(0)
const combo = ref(0)
const comboMax = ref(0)
const keys = ref({ ok: 0, all: 0 })
const missed = ref<Word[]>([])
const record = ref(getRecord('shooter'))
const stage = ref<HTMLElement>()
const canvas = ref<HTMLCanvasElement>()
const toast = ref<{ kind: 'miss' | 'wave'; text: string } | null>(null)
const size = ref({ w: 900, h: 600 })

useFocusMode(computed(() => state.value === 'play'))

const WAVES = 10
const PER_WAVE = 6
let raf = 0
let last = 0
let spawnIn = 0
let cursor = 0
let nextId = 1
let playMs = 0

/** Tốc độ rơi (px/giây) và khoảng cách giữa hai thẻ tăng dần theo mốc */
const speed = computed(() => 28 + Math.min(wave.value, 14) * 7)
const spawnGap = computed(() => Math.max(1.1, 3.4 - wave.value * 0.22))
const maxOnScreen = computed(() => Math.min(2 + Math.floor(wave.value / 2), 5))
const floorY = computed(() => size.value.h - 120) // vạch sáng phía trên súng

onMounted(async () => { topics.value = (await api.get('/topics')).data.data })
onBeforeUnmount(() => { cancelAnimationFrame(raf); window.removeEventListener('keydown', onKey); window.removeEventListener('resize', measure) })
onMounted(() => window.addEventListener('resize', measure))

async function start(words?: Word[]) {
  pool.value = words ?? (await api.get('/words/random', { params: { limit: 100, topic: topic.value || undefined } })).data.data
  if (words) pool.value = [...words, ...shuffle(pool.value)]
  cards.value = []; lockedId.value = null
  score.value = 0; kills.value = 0; lives.value = 3; wave.value = 1; waveKills.value = 0
  combo.value = 0; comboMax.value = 0; keys.value = { ok: 0, all: 0 }; missed.value = []
  cursor = 0; spawnIn = 0.3; playMs = 0; sparks = []; beams = []; toast.value = null
  state.value = 'play'; paused.value = false
  await nextTick()
  measure()
  last = performance.now()
  raf = requestAnimationFrame(loop)
  window.addEventListener('keydown', onKey)
}

function measure() {
  if (!stage.value) return
  size.value = { w: stage.value.clientWidth, h: stage.value.clientHeight }
  if (canvas.value) {
    const dpr = window.devicePixelRatio || 1
    canvas.value.width = size.value.w * dpr
    canvas.value.height = size.value.h * dpr
    canvas.value.getContext('2d')?.setTransform(dpr, 0, 0, dpr, 0, 0)
  }
}

// ---- Hiệu ứng trên canvas (bản gốc cũng vẽ vạch sáng, tia bắn, tia nổ trên canvas fxCanvas) ----
interface Spark { x: number; y: number; vx: number; vy: number; life: number; color: string }
let sparks: Spark[] = []
let beams: { x: number; y: number; life: number }[] = []
function burst(x: number, y: number, color: string, n = 22) {
  for (let i = 0; i < n; i++) {
    const a = Math.random() * Math.PI * 2, v = 60 + Math.random() * 220
    sparks.push({ x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, life: 0.6 + Math.random() * 0.4, color })
  }
}
function draw(dt: number) {
  const ctx = canvas.value?.getContext('2d')
  if (!ctx) return
  const { w, h } = size.value
  ctx.clearRect(0, 0, w, h)
  // vạch sáng: thẻ chạm vạch là mất mạng
  const g = ctx.createLinearGradient(0, 0, w, 0)
  g.addColorStop(0, 'rgba(56,189,248,0)'); g.addColorStop(0.5, 'rgba(56,189,248,.9)'); g.addColorStop(1, 'rgba(56,189,248,0)')
  ctx.save(); ctx.shadowColor = '#38bdf8'; ctx.shadowBlur = 14; ctx.fillStyle = g; ctx.fillRect(12, floorY.value, w - 24, 2); ctx.restore()
  // tia bắn từ súng tới thẻ
  beams = beams.filter((b) => (b.life -= dt) > 0)
  for (const b of beams) {
    ctx.save(); ctx.globalAlpha = Math.min(1, b.life * 8); ctx.strokeStyle = '#7dd3fc'; ctx.lineWidth = 2; ctx.shadowColor = '#38bdf8'; ctx.shadowBlur = 10
    ctx.beginPath(); ctx.moveTo(w / 2, h - 70); ctx.lineTo(b.x, b.y); ctx.stroke(); ctx.restore()
  }
  // tia nổ
  sparks = sparks.filter((p) => (p.life -= dt) > 0)
  for (const p of sparks) {
    p.x += p.vx * dt; p.y += p.vy * dt; p.vy += 260 * dt
    ctx.globalAlpha = Math.min(1, p.life * 2); ctx.fillStyle = p.color
    ctx.beginPath(); ctx.arc(p.x, p.y, 2.2, 0, Math.PI * 2); ctx.fill()
  }
  ctx.globalAlpha = 1
}
function showToast(kind: 'miss' | 'wave', text: string) {
  toast.value = { kind, text }
  setTimeout(() => { if (toast.value?.text === text) toast.value = null }, 1400)
}

function spawn() {
  if (cursor >= pool.value.length) cursor = 0
  const word = pool.value[cursor++]
  if (!word) return
  // tránh trùng chữ đầu với thẻ đang rơi để việc "khoá" thẻ không bị nhập nhằng
  if (cards.value.some((c) => c.word.word[0]?.toLowerCase() === word.word[0]?.toLowerCase())) return
  const margin = 120
  cards.value.push({ id: nextId++, word, x: margin + Math.random() * (size.value.w - margin * 2), y: 40, typed: 0, hints: 0, wrong: false })
}

function loop(now: number) {
  const dt = Math.min((now - last) / 1000, 0.1)
  last = now
  if (!paused.value) {
    playMs += dt * 1000
    spawnIn -= dt
    if (spawnIn <= 0 && cards.value.length < maxOnScreen.value) { spawn(); spawnIn = spawnGap.value }
    for (const c of cards.value) c.y += speed.value * dt
    for (const c of cards.value.filter((c) => c.y >= floorY.value)) lose(c)
  }
  draw(paused.value ? 0 : dt)
  if (state.value === 'play') raf = requestAnimationFrame(loop)
}

function lose(c: Card) {
  cards.value = cards.value.filter((x) => x !== c)
  if (lockedId.value === c.id) lockedId.value = null
  combo.value = 0
  missed.value.push(c.word)
  burst(c.x, floorY.value, '#f87171', 16)
  showToast('miss', `Trượt: ${c.word.word}`)
  saveWordStatus(c.word, 'learning') // trượt thì đưa vào danh sách cần ôn
  if (--lives.value <= 0) finish()
}

function kill(c: Card) {
  cards.value = cards.value.filter((x) => x !== c)
  lockedId.value = null
  kills.value++
  combo.value++
  comboMax.value = Math.max(comboMax.value, combo.value)
  score.value += 10 * wave.value + Math.min(combo.value, 10) * 2
  if (sound.value) speak(c.word.word)
  burst(c.x, c.y, '#fcd34d')
  if (++waveKills.value >= PER_WAVE) {
    wave.value++; waveKills.value = 0
    showToast('wave', wave.value > WAVES ? `Vô tận · Mốc ${wave.value}` : `Qua mốc! Mốc ${wave.value}/${WAVES}`)
  }
}

/** Ký tự tiếp theo cần gõ của thẻ (bỏ qua khoảng trắng, dấu gạch) */
const answerOf = (c: Card) => c.word.word.toLowerCase()
function advanceSeparators(c: Card) {
  const a = answerOf(c)
  while (c.typed < a.length && /[^a-z0-9]/.test(a[c.typed]!)) c.typed++
}

function type(ch: string) {
  keys.value.all++
  let target = cards.value.find((c) => c.id === lockedId.value)
  if (!target) {
    // chưa khoá: chọn thẻ thấp nhất (gần vạch nhất) có chữ đầu khớp
    target = [...cards.value].sort((a, b) => b.y - a.y).find((c) => answerOf(c)[c.typed] === ch)
    if (target) lockedId.value = target.id
  }
  if (target && answerOf(target)[target.typed] === ch) {
    keys.value.ok++
    beams.push({ x: target.x, y: target.y, life: 0.12 })
    target.typed++
    advanceSeparators(target)
    if (target.typed >= answerOf(target).length) kill(target)
  } else {
    combo.value = 0
    if (target) { target.wrong = true; setTimeout(() => (target!.wrong = false), 250) }
  }
}

/** Tab: lộ thêm một chữ của thẻ đang khoá (hoặc thẻ gần vạch nhất), không tính điểm chữ đó */
function hint() {
  const c = cards.value.find((x) => x.id === lockedId.value) ?? [...cards.value].sort((a, b) => b.y - a.y)[0]
  if (!c) return
  lockedId.value = c.id
  c.typed++; c.hints++
  advanceSeparators(c)
  if (c.typed >= answerOf(c).length) kill(c)
}

function onKey(e: KeyboardEvent) {
  if (state.value !== 'play') return
  if (e.key === 'Escape') return void (paused.value = !paused.value)
  if (paused.value) return
  if (e.key === 'Tab') { e.preventDefault(); return hint() }
  if (e.key === 'Backspace') { lockedId.value = null; return }
  if (e.key.length === 1 && /[a-z0-9]/i.test(e.key) && !e.ctrlKey && !e.metaKey) type(e.key.toLowerCase())
}

function finish() {
  state.value = 'done'
  cancelAnimationFrame(raf)
  window.removeEventListener('keydown', onKey)
  saveRecord('shooter', score.value)
  record.value = getRecord('shooter')
}

/** Ô chữ trên thẻ: chữ đã gõ, chữ gợi ý đầu, ô trống, dấu cách */
function slots(c: Card) {
  return [...c.word.word].map((ch, i) => {
    if (/[\s\-/]/.test(ch)) return { ch: ' ', state: 'sep', next: false }
    if (i < c.typed) return { ch, state: 'typed', next: false }
    if (mode.value === 'copy' || (i === 0 && c.typed === 0)) return { ch, state: 'hint', next: i === c.typed }
    return { ch: '\u00a0', state: 'blank', next: i === c.typed }
  })
}
/** Súng xoay về phía thẻ đang khoá */
const turretAngle = computed(() => {
  const c = cards.value.find((x) => x.id === lockedId.value)
  if (!c) return 0
  return (Math.atan2(c.x - size.value.w / 2, size.value.h - 60 - c.y) * 180) / Math.PI
})

// Màn kết quả
const accuracy = computed(() => (keys.value.all ? Math.round((100 * keys.value.ok) / keys.value.all) : 0))
const wpm = computed(() => (playMs > 5000 && kills.value ? (kills.value / (playMs / 60000)).toFixed(1) : '--'))
const topicName = computed(() => topics.value.find((t) => t.slug === topic.value)?.name ?? 'Tất cả chủ đề')
const TURRET = '<defs><linearGradient id="shooterShipBody" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#e0f2fe"/><stop offset="100%" stop-color="#38bdf8"/></linearGradient></defs><path d="M24 4 L35 34 L24 28 L13 34 Z" fill="url(#shooterShipBody)" stroke="#7dd3fc" stroke-width="1.5" stroke-linejoin="round"/><circle cx="24" cy="20" r="3.4" fill="#0f172a" stroke="#38bdf8" stroke-width="1.4"/><path d="M21 31 L24 41 L27 31 Z" fill="#f59e0b" opacity="0.9"/>'
</script>

<template>
  <LearnTabs />
  <VocabModes>
    <!-- ===== Màn chuẩn bị ===== -->
    <section v-if="state === 'intro'" class="sHWz_q_readyCard" aria-labelledby="shooter-ready-title">
      <div class="sHWz_q_readyPreview">
        <div class="sHWz_q_readyHead">
          <span class="sHWz_q_readyBadge">Sông Hoài · Hội An</span>
          <h2 id="shooter-ready-title" class="sHWz_q_readyTitle">Bắn từ vựng</h2>
        </div>
        <div class="sHWz_q_previewWord" aria-label="Ví dụ">
          <span class="sHWz_q_previewPrompt">trung tâm thành phố</span>
          <span class="sHWz_q_previewSlots">{{ mode === 'copy' ? 'downtown' : 'd_______' }}</span>
        </div>
      </div>
      <div class="sHWz_q_setup">
        <p class="sHWz_q_readySub">Gõ từ tiếng Anh trước khi thẻ chạm vạch sáng. Trượt một thẻ, mất một mạng.</p>
        <div class="sHWz_q_optionGroup">
          <span class="sHWz_q_optionLabel">Cách chơi</span>
          <div class="sHWz_q_choiceRow" role="radiogroup" aria-label="Chế độ hiển thị từ">
            <button type="button" role="radio" :aria-checked="mode === 'recall'" class="sHWz_q_choiceBtn" :class="{ sHWz_q_choiceBtnActive: mode === 'recall' }" @click="mode = 'recall'">
              <TmIcon :d="I.sparkle" /><span><strong>Nhớ và gõ</strong><small>Gợi ý chữ đầu</small></span>
            </button>
            <button type="button" role="radio" :aria-checked="mode === 'copy'" class="sHWz_q_choiceBtn" :class="{ sHWz_q_choiceBtnActive: mode === 'copy' }" @click="mode = 'copy'">
              <TmIcon :d="I.type" /><span><strong>Gõ theo mẫu</strong><small>Hiện từ tiếng Anh</small></span>
            </button>
          </div>
        </div>
        <div class="sHWz_q_optionGroup">
          <span class="sHWz_q_optionLabel">Nguồn từ <span>· {{ topics.reduce((s, t) => s + (t.words_count ?? 0), 0).toLocaleString('vi-VN') }} từ</span></span>
          <select v-model="topic" class="sHWz_q_topicSelect" aria-label="Chọn chủ đề từ vựng bắn chữ">
            <option value="">Tất cả {{ topics.length }} chủ đề</option>
            <option v-for="t in topics" :key="t.slug" :value="t.slug">{{ t.name }}</option>
          </select>
        </div>
        <button type="button" class="sHWz_q_startBtn" @click="start()"><TmIcon :d="I.zap" />Bắt đầu bắn từ</button>
        <div class="sHWz_q_rulesGrid">
          <span title="Tốc độ tăng dần, sau mốc cuối là chế độ vô tận"><TmIcon :d="I.flag" :size="14" /> {{ WAVES }} mốc</span>
          <span><TmIcon :d="I.shield" :size="14" /> 3 mạng</span>
          <span><TmIcon :d="I.trophy" :size="14" /> Kỷ lục {{ record }}</span>
        </div>
        <small class="sHWz_q_srsNote">Từ bỏ lỡ sẽ được lưu lại để ôn. Qua mốc {{ WAVES }}, bạn có thể chơi tiếp không giới hạn.</small>
      </div>
    </section>

    <!-- ===== Đang chơi ===== -->
    <section v-else-if="state === 'play'" class="sHWz_q_playWrap">
      <div class="sHWz_q_arenaShell">
        <header class="sHWz_q_hud">
          <div class="sHWz_q_hudLeft">
            <button type="button" class="sHWz_q_hudExitBtn" aria-label="Thoát trò chơi" @click="finish(); state = 'intro'"><TmIcon :d="I.x" /><span>Thoát</span></button>
            <span class="sHWz_q_hudScore" :aria-label="`Điểm ${score}`"><TmIcon :d="I.trophy" /><strong>{{ score }}</strong></span>
            <span v-if="combo >= 3" class="sHWz_q_hudCombo">x{{ combo }}</span>
          </div>
          <div class="sHWz_q_hudLives" :aria-label="`Còn ${lives} trên 3 mạng`">
            <span v-for="i in 3" :key="i" class="sHWz_q_lifePip" :data-alive="i <= lives"><TmIcon :d="I.shield" :size="14" /></span>
          </div>
          <div class="sHWz_q_hudRight">
            <span class="sHWz_q_hudWave"><TmIcon :d="I.flag" :size="13" />Mốc {{ wave }}/{{ WAVES }}<small> · {{ waveKills }}/{{ PER_WAVE }}</small></span>
            <button type="button" class="sHWz_q_hudIconBtn" title="Gợi ý chữ tiếp theo (Tab)" aria-label="Gợi ý chữ tiếp theo" @click="hint"><TmIcon :d="I.tip" :size="15" /></button>
            <button type="button" class="sHWz_q_hudIconBtn" :title="sound ? 'Tắt phát âm từ' : 'Bật phát âm từ'" aria-label="Phát âm từ" :aria-pressed="sound" @click="sound = !sound"><TmIcon :d="I.volume" :size="15" /></button>
            <button type="button" class="sHWz_q_hudIconBtn" title="Tạm dừng (Esc)" aria-label="Tạm dừng" @click="paused = !paused"><TmIcon :d="paused ? I.play : I.pause" :size="15" /></button>
          </div>
        </header>
        <div class="sHWz_q_waveBarTrack" aria-hidden="true"><div class="sHWz_q_waveBarFill" :style="{ width: `${(100 * waveKills) / PER_WAVE}%` }" /></div>
        <div ref="stage" class="sHWz_q_stage" aria-live="polite">
          <canvas ref="canvas" class="sHWz_q_fxCanvas" aria-hidden="true" :style="{ width: `${size.w}px`, height: `${size.h}px` }" />
          <div v-if="toast" :class="toast.kind === 'miss' ? 'sHWz_q_missToast' : 'sHWz_q_waveToast'" role="status">{{ toast.text }}</div>
          <div class="sHWz_q_wordLayer">
            <button v-for="c in cards" :key="c.id" type="button" class="sHWz_q_wordCard" tabindex="-1"
              :data-locked="c.id === lockedId" :data-wrong="c.wrong" :data-danger="c.y > floorY - 90"
              :style="{ transform: `translate3d(${c.x}px, ${c.y}px, 0) translate(-50%, -50%)` }">
              <span class="sHWz_q_wordPrompt">{{ c.word.meaning }}</span>
              <span class="sHWz_q_wordSlots" aria-hidden="true">
                <span v-for="(s, i) in slots(c)" :key="i" class="sHWz_q_slot" :data-state="s.state" :data-next="s.next || undefined">{{ s.ch }}</span>
              </span>
            </button>
          </div>
          <div class="sHWz_q_turretWrap">
            <svg class="sHWz_q_turretSvg" viewBox="0 0 48 48" width="44" height="44" :style="{ transform: `rotate(${turretAngle}deg)` }" v-html="TURRET" />
            <span class="sHWz_q_deckLabel">{{ topicName }}</span>
          </div>
          <div v-if="paused" class="sHWz_q_pauseOverlay" role="dialog" aria-label="Trò chơi đang tạm dừng">
            <div class="sHWz_q_pauseCard">
              <h3>Đang tạm dừng</h3>
              <p>Mốc {{ wave }} · {{ kills }} từ đã bắn hạ · {{ score }} điểm</p>
              <div class="sHWz_q_pauseActions">
                <button type="button" class="sHWz_q_primaryAction" @click="paused = false"><TmIcon :d="I.play" />Tiếp tục</button>
                <button type="button" class="sHWz_q_ghostDarkBtn" @click="finish"><TmIcon :d="I.check" />Xem kết quả ngay</button>
              </div>
            </div>
          </div>
        </div>
        <footer class="sHWz_q_controlsBar">
          <div class="sHWz_q_keyHints">
            <span><kbd>A–Z</kbd> Gõ để bắn</span>
            <span><kbd>Tab</kbd> Gợi ý chữ</span>
            <span><kbd>Esc</kbd> Tạm dừng</span>
          </div>
          <div class="sHWz_q_controlsRight">
            <button type="button" class="sHWz_q_barBtn" @click="finish"><TmIcon :d="I.award" />Kết thúc</button>
          </div>
        </footer>
      </div>
    </section>

    <!-- ===== Kết quả ===== -->
    <section v-else class="sHWz_q_finishWrap" aria-labelledby="shooter-finish-title">
      <div class="sHWz_q_resultBanner">
        <div class="sHWz_q_resultTop"><span class="sHWz_q_brandTag">HỘI AN · BẮN TỪ VỰNG</span></div>
        <div class="sHWz_q_resultScoreRow">
          <strong class="sHWz_q_resultScore">{{ score }}</strong>
          <div class="sHWz_q_resultScoreMeta">
            <h2 id="shooter-finish-title">Đạt Mốc {{ wave }}/{{ WAVES }}</h2>
            <span>{{ topicName }}{{ score > 0 && score >= record ? ' · Kỷ lục mới!' : '' }}</span>
          </div>
        </div>
        <div class="sHWz_q_resultStats">
          <div><strong>{{ kills }}</strong><span>Từ bắn hạ</span></div>
          <div><strong>{{ accuracy }}%</strong><span>Độ chuẩn phím</span></div>
          <div><strong>{{ comboMax }}x</strong><span>Combo max</span></div>
          <div><strong>{{ wpm }}</strong><span>Từ / phút</span></div>
        </div>
      </div>
      <div v-if="missed.length" class="sHWz_q_missedBox">
        <div class="sHWz_q_missedHead">
          <div>
            <h3>Từ làm bạn mất mạng ({{ missed.length }})</h3>
            <p>Đã đánh dấu "đang học" để bạn gặp lại ở phiên Flashcard.</p>
          </div>
          <RouterLink class="sHWz_q_rescueLink" to="/hoc/flashcard"><TmIcon :d="I.cards" />Ôn Flashcard<TmIcon :d="I.arrowRight" /></RouterLink>
        </div>
        <ul class="sHWz_q_missedItems">
          <li v-for="w in missed" :key="w.id" class="sHWz_q_missedItem">
            <div class="sHWz_q_missedRow">
              <div class="sHWz_q_missedWordInfo">
                <strong>{{ w.word }}</strong>
                <span v-if="w.pos" class="sHWz_q_posChip">{{ w.pos }}</span>
                <span v-if="w.ipa" class="sHWz_q_ipaText">{{ w.ipa }}</span>
              </div>
              <button type="button" class="sHWz_q_audioSmallBtn" :aria-label="`Phát âm ${w.word}`" @click="speak(w.word)"><TmIcon :d="I.volume" /></button>
            </div>
            <p class="sHWz_q_missedVi">{{ w.meaning }}</p>
          </li>
        </ul>
      </div>
      <div class="sHWz_q_finishActions">
        <button v-if="missed.length" type="button" class="sHWz_q_secondaryAction" @click="start([...missed])"><TmIcon :d="I.flag" />Bắn lại {{ missed.length }} từ vừa trượt</button>
        <button type="button" class="sHWz_q_primaryAction" @click="start()"><TmIcon :d="I.rotate" />Chơi lượt mới</button>
        <button type="button" class="sHWz_q_ghostAction" @click="state = 'intro'">Đổi chế độ / nguồn từ</button>
      </div>
    </section>
  </VocabModes>
</template>
