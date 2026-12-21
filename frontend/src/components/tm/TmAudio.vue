<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'

/**
 * Trình phát audio theo markup gốc (_8Vcwza_*): chọn tốc độ, lùi/tiến 5 giây, lặp đoạn A-B.
 * Dùng thẻ <audio> ẩn và tự vẽ nút, vì thanh điều khiển mặc định của trình duyệt không đổi kiểu được.
 * `hotkeys`: bật phím tắt Space / J / L / R (chỉ bật cho trình phát chính trên trang).
 * `autoplay`: tự phát khi vừa hiện (giống bản gốc: sang câu mới là audio chạy luôn). Trình duyệt chỉ cho
 *  phát khi người dùng vừa thao tác (bấm, gõ phím), nên lỗi chặn tự phát được bỏ qua.
 * Sự kiện `play`: báo cho màn cha khi audio bắt đầu phát (Part 2 chỉ mở đáp án sau lúc này).
 * `skip`: số giây tua của nút -/+ và phím J/L (bản gốc: Part 1, 2 là 5 giây, Part 3, 4 là 3 giây).
 * Hàm `play()` được expose để màn cha tự phát (vd. hết 8 giây đọc trước của Part 3, 4).
 */
const props = withDefaults(defineProps<{ src: string; title?: string; hotkeys?: boolean; autoplay?: boolean; skip?: number }>(), {
  title: 'Audio',
  hotkeys: false,
  autoplay: false,
  skip: 5,
})
const emit = defineEmits<{ play: [] }>()

const el = ref<HTMLAudioElement | null>(null)
const playing = ref(false)
const time = ref(0)
const duration = ref(0)
const rate = ref(1)
const SPEEDS = [0.75, 0.85, 1, 1.15, 1.25, 1.5]
/** Lặp A-B: bấm lần 1 đặt A, lần 2 đặt B, lần 3 tắt */
const loopA = ref<number | null>(null)
const loopB = ref<number | null>(null)

const fmt = (s: number) => `${Math.floor(s / 60)}:${String(Math.floor(s % 60)).padStart(2, '0')}`

function toggle() {
  const a = el.value
  if (!a) return
  if (a.paused) a.play().catch(() => {})
  else a.pause()
}
/** Màn cha gọi để phát ngay (trình duyệt có thể chặn nếu người dùng chưa thao tác) */
function play() {
  el.value?.play().catch(() => {})
}
defineExpose({ play })

function seek(delta: number) {
  if (el.value) el.value.currentTime = Math.max(0, Math.min(duration.value, el.value.currentTime + delta))
}
function setRate(r: number) {
  rate.value = r
  if (el.value) el.value.playbackRate = r
}
const cycleRate = () => setRate(SPEEDS[(SPEEDS.indexOf(rate.value) + 1) % SPEEDS.length]!)
function ab() {
  if (loopA.value === null) loopA.value = time.value
  else if (loopB.value === null) loopB.value = Math.max(time.value, loopA.value + 0.5)
  else loopA.value = loopB.value = null
}
function onTime() {
  // Có thể gọi tới đúng lúc thẻ audio vừa bị gỡ (chuyển sang tab khác) nên kiểm tra trước
  const a = el.value
  if (!a) return
  time.value = a.currentTime
  if (loopA.value !== null && loopB.value !== null && a.currentTime >= loopB.value) a.currentTime = loopA.value
}
function onInput(e: Event) {
  if (el.value) el.value.currentTime = Number((e.target as HTMLInputElement).value)
}

// Đổi câu (src mới) thì về đầu, giữ tốc độ đã chọn
watch(() => props.src, () => {
  playing.value = false
  time.value = 0
  loopA.value = loopB.value = null
})

function onKey(e: KeyboardEvent) {
  const t = e.target as HTMLElement
  if (['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName)) return
  if (e.code === 'Space') { e.preventDefault(); toggle() }
  else if (e.key === 'j' || e.key === 'J') seek(-props.skip)
  else if (e.key === 'l' || e.key === 'L') seek(props.skip)
  else if (e.key === 'r' || e.key === 'R') { if (el.value) { el.value.currentTime = 0; el.value.play().catch(() => {}) } }
}
onMounted(() => {
  if (props.hotkeys) window.addEventListener('keydown', onKey)
  if (props.autoplay) el.value?.play().catch(() => {})
})
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <div class="_8Vcwza_playerContainer" role="group" :aria-label="title">
    <audio
      ref="el" :src="src" preload="metadata"
      @play="playing = true; emit('play')" @pause="playing = false" @ended="playing = false"
      @timeupdate="onTime" @loadedmetadata="duration = el!.duration; el!.playbackRate = rate"
    />
    <div class="_8Vcwza_topRow">
      <div class="_8Vcwza_titleGroup">
        <div class="_8Vcwza_audioWave" :class="{ _8Vcwza_paused: !playing }"><span /><span /><span /></div>
        <span>{{ title }}</span>
      </div>
      <div class="_8Vcwza_speedGroup">
        <button v-for="s in SPEEDS" :key="s" type="button" class="_8Vcwza_speedBtn" :class="{ _8Vcwza_active: rate === s }" @click="setRate(s)">{{ s }}x</button>
      </div>
    </div>
    <div class="_8Vcwza_controlsRow">
      <button type="button" class="_8Vcwza_mainBtn" :aria-label="playing ? 'Dừng' : 'Phát'" @click="toggle">
        <svg v-if="playing" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16" /><rect x="14" y="4" width="4" height="16" /></svg>
        <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="5,3 19,12 5,21" /></svg>
      </button>
      <button type="button" class="_8Vcwza_rewindBtn" :title="`Lùi lại ${skip} giây`" @click="seek(-skip)">-{{ skip }}s</button>
      <button type="button" class="_8Vcwza_rewindBtn" :title="`Tua tới ${skip} giây`" @click="seek(skip)">+{{ skip }}s</button>
      <button type="button" class="_8Vcwza_speedCycleBtn" :aria-label="`Tốc độ ${rate} lần, bấm để đổi`" @click="cycleRate">{{ rate }}×</button>
      <button type="button" class="_8Vcwza_abBtn" :class="{ _8Vcwza_active: loopA !== null, _8Vcwza_looping: loopB !== null }" title="Lặp đoạn A-B (Shadowing)" @click="ab">
        {{ loopA === null ? 'A-B' : loopB === null ? 'A-…' : 'A↻B' }}
      </button>
      <div class="_8Vcwza_progressContainer">
        <input class="_8Vcwza_progressBar" type="range" min="0" :max="duration || 0" step="0.1" :value="time" aria-label="Tiến trình phát âm thanh" @input="onInput" />
        <div class="_8Vcwza_timeRow"><span>{{ fmt(time) }}</span><span>{{ fmt(duration || 0) }}</span></div>
      </div>
    </div>
    <div v-if="hotkeys" class="_8Vcwza_shortcuts">Space phát/dừng · J/L lùi/tiến {{ skip }}s · R nghe lại</div>
  </div>
</template>
