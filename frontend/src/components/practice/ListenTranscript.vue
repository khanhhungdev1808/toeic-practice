<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'
import { speak, speakerName, type TranscriptLine } from '@/lib/transcript'

/**
 * Khung "Lời thoại tương tác" theo markup gốc (wx_VCW_*, YJDpPa_*): mỗi dòng có nhãn
 * (Câu hỏi / Lựa chọn A...), câu tiếng Anh, nút loa nghe lại và bản dịch tiếng Việt bên dưới.
 * Dòng đáp án đúng được tô xanh kèm nhãn "Đáp án đúng".
 * Part 3, 4: mỗi dòng là một lượt nói, nhãn Người phụ nữ / Người đàn ông (wx_VCW_woman, wx_VCW_man).
 * Slot mặc định: chèn khối lời giải (AnswerInsight) giữa tiêu đề và các dòng, giống bản gốc.
 * dictatable: hiện nút "Chép chính tả bài này" ở góc phải tiêu đề (bắn sự kiện dictate).
 */
const props = withDefaults(defineProps<{ lines: TranscriptLine[]; title: string; answer?: string | null; optionWord?: string; dictatable?: boolean }>(), {
  answer: null,
  optionWord: 'Lựa chọn',
  dictatable: false,
})
const emit = defineEmits<{ dictate: [] }>()

const playingIdx = ref<number | null>(null)
function play(i: number, text: string) {
  playingIdx.value = i
  speak(text)
  // Giọng đọc của trình duyệt không báo chính xác lúc dừng trên mọi máy, nên tắt trạng thái sau một khoảng ước lượng
  window.setTimeout(() => playingIdx.value === i && (playingIdx.value = null), 600 + text.length * 70)
}
onBeforeUnmount(() => 'speechSynthesis' in window && window.speechSynthesis.cancel())

const badge = (l: TranscriptLine) =>
  l.kind === 'speaker' ? speakerName(l, 3) : l.kind === 'option' ? `${props.optionWord} (${l.label})` : 'Câu hỏi / Phát biểu'
const badgeClass = (l: TranscriptLine) =>
  l.kind === 'speaker' ? (l.label === 'M' ? 'wx_VCW_man' : 'wx_VCW_woman') : l.kind === 'option' ? 'wx_VCW_option' : 'wx_VCW_prompt'
</script>

<template>
  <div class="wx_VCW_container">
    <div class="wx_VCW_headerRow">
      <div class="wx_VCW_titleArea">
        <span class="wx_VCW_titleIcon"><TmIcon :d="I.fileText" :size="18" /></span>
        <span class="wx_VCW_titleText">{{ title }}</span>
      </div>
      <div v-if="dictatable" class="wx_VCW_headerActions">
        <button type="button" class="wx_VCW_dictateBtn" @click="emit('dictate')"><TmIcon :d="I.headphones" :size="15" /><span>Chép chính tả bài này</span></button>
      </div>
    </div>
    <slot />
    <div class="wx_VCW_linesList" role="group" aria-label="Các câu trong lời thoại">
      <div
        v-for="(l, i) in lines" :key="i" :data-line-index="i" class="wx_VCW_lineItem"
        :class="{ wx_VCW_isCorrect: answer && l.kind === 'option' && l.label === answer, wx_VCW_isPlaying: playingIdx === i }"
      >
        <div class="wx_VCW_lineTop">
          <div style="display: flex; align-items: center; gap: 8px">
            <span class="wx_VCW_speakerBadge" :class="badgeClass(l)">{{ badge(l) }}</span>
            <span v-if="answer && l.kind === 'option' && l.label === answer" class="wx_VCW_correctTag"><TmIcon :d="I.checkCircle" :size="14" /> Đáp án đúng</span>
          </div>
        </div>
        <div class="YJDpPa_linePair">
          <div class="wx_VCW_lineContentRow">
            <div class="wx_VCW_lineText">{{ l.text }}</div>
            <button type="button" class="wx_VCW_lineAudioBtn" title="Nghe câu này (giọng đọc máy)" aria-label="Nghe câu này" :aria-pressed="playingIdx === i" @click="play(i, l.text)">
              <TmIcon :d="I.volume" :size="16" />
            </button>
          </div>
          <div v-if="l.vi" class="YJDpPa_translationPara" lang="vi">{{ l.vi }}</div>
        </div>
      </div>
    </div>
    <div class="wx_VCW_hintNote">
      <TmIcon :d="I.volume" :size="14" />
      <span>Bấm loa để nghe lại từng câu (giọng đọc của trình duyệt).</span>
    </div>
  </div>
</template>
