<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { Question } from '@/api/types'
import AnswerInsight from '@/components/practice/AnswerInsight.vue'
import BookmarkButton from '@/components/practice/BookmarkButton.vue'
import DictationPanel from '@/components/practice/DictationPanel.vue'
import ListenTranscript from '@/components/practice/ListenTranscript.vue'
import TmAudio from '@/components/tm/TmAudio.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { catLabel } from '@/lib/categories'
import type { RunResult } from '@/lib/practice'
import { I } from '@/lib/tmIcons'
import { optionTexts, parseTranscript } from '@/lib/transcript'

/**
 * Màn một câu Part 1 (Mô tả tranh), dựng theo markup gốc JxckKq_*:
 * cột trái là ảnh + audio, cột phải là chip, tab chế độ, 4 phương án và phần phản hồi.
 *
 * Chuyển động lấy từ CSS gốc, chỉ cần đổi class đúng lúc:
 * - Chọn xong: nút đáp án đổi màu (transition 180ms), phương án còn lại mờ đi (JxckKq_dimmed),
 *   khối phản hồi trượt vào bằng keyframes JxckKq_feedbackIn.
 * - Chip chuyên đề chỉ hiện sau khi chấm (giống bản gốc, để tên dạng câu không gợi ý đáp án).
 */
const props = defineProps<{ q: Question; n: number; result?: RunResult; tipSaved?: boolean; autoplay?: boolean }>()
const emit = defineEmits<{ choose: [label: string]; reveal: []; saveTip: [] }>()

const tab = ref<'do' | 'dictation' | 'transcript'>('do')
// Màn cha giữ nguyên component khi sang câu (để nút đáp án chuyển màu mượt về trạng thái chưa chọn, như bản gốc),
// nên tự đưa tab về "Làm bài" mỗi khi đổi câu
watch(() => props.q.id, () => (tab.value = 'do'))
const texts = computed(() => optionTexts(props.result?.detail.transcript))
const lines = computed(() => parseTranscript(props.result?.detail.transcript, props.result?.detail.translation))

function state(label: string) {
  const r = props.result
  if (!r) return ''
  if (label === r.detail.answer) return 'JxckKq_correct'
  return label === r.selected ? 'JxckKq_incorrect' : 'JxckKq_dimmed'
}
const verdict = computed(() => {
  const r = props.result!
  if (r.correct) return 'Chính xác!'
  return r.selected ? `Bạn chọn (${r.selected}) · Chưa đúng · đáp án là ${r.detail.answer}` : `Bỏ qua · đáp án là ${r.detail.answer}`
})
</script>

<template>
  <div class="JxckKq_workspaceSplit">
    <div class="JxckKq_mediaColumn">
      <div class="JxckKq_card JxckKq_mediaCard">
        <div v-if="q.image_url" class="JxckKq_imageWrapper">
          <img :alt="`Ảnh câu ${n}`" class="JxckKq_questionImage" loading="eager" :src="q.image_url" />
        </div>
        <TmAudio v-if="q.audio_url" :key="q.audio_url" :src="q.audio_url" :title="`Audio Câu ${n}`" hotkeys :autoplay="autoplay" />
      </div>
    </div>

    <div class="JxckKq_interactionColumn">
      <div class="JxckKq_card">
        <div class="JxckKq_chipRow">
          <span v-if="result && q.category" class="JxckKq_chip JxckKq_chipSkill">{{ catLabel(q.category) }}</span>
          <div class="JxckKq_chipTools"><BookmarkButton :question-id="q.id" /></div>
        </div>
        <div class="JxckKq_modeTabsContainer" role="group" aria-label="Chế độ luyện tập">
          <button type="button" :aria-pressed="tab === 'do'" class="JxckKq_modeTabBtn" :class="{ JxckKq_activeModeTab: tab === 'do' }" @click="tab = 'do'">
            <TmIcon :d="I.trophy" :size="16" /> Làm bài
          </button>
          <button type="button" :aria-pressed="tab === 'dictation'" class="JxckKq_modeTabBtn" :class="{ JxckKq_activeModeTab: tab === 'dictation' }" @click="tab = 'dictation'">
            <TmIcon :d="I.headphones" :size="16" /> Chép chính tả
          </button>
          <button type="button" :aria-pressed="tab === 'transcript'" class="JxckKq_modeTabBtn" :class="{ JxckKq_activeModeTab: tab === 'transcript' }" @click="tab = 'transcript'">
            <TmIcon :d="I.fileText" :size="16" /> Xem lời thoại
          </button>
        </div>

        <template v-if="tab === 'do'">
          <p class="JxckKq_prompt">Chọn câu mô tả đúng bức ảnh.</p>
          <div class="JxckKq_optionsGrid" :class="{ JxckKq_optionsCompact: !result }">
            <button
              v-for="c in q.choices" :key="c.label" type="button" class="JxckKq_optionBtn" :class="state(c.label)"
              :aria-pressed="result?.selected === c.label" :aria-label="result ? undefined : `Đáp án ${c.label}`" :disabled="!!result"
              @click="emit('choose', c.label)"
            >
              <span class="JxckKq_optionLetter Z6gZxG_letter">{{ c.label }}</span>
              <span class="JxckKq_optionText" :class="{ JxckKq_optionTextMuted: !result }">{{ result ? texts[c.label] ?? `(${c.label})` : `Phương án ${c.label}` }}</span>
              <span class="JxckKq_optionStatus">
                <template v-if="state(c.label) === 'JxckKq_correct'"><TmIcon :d="I.check" :size="16" /><span class="JxckKq_optionStatusText">Đáp án đúng</span></template>
                <template v-else-if="state(c.label) === 'JxckKq_incorrect'"><TmIcon :d="I.x" :size="16" /><span class="JxckKq_optionStatusText">Bạn chọn</span></template>
              </span>
            </button>
          </div>
          <div v-if="!result" class="JxckKq_guessRow">
            <p class="JxckKq_keyHint">Phím <kbd>A</kbd>–<kbd>D</kbd> để chọn đáp án</p>
          </div>
          <div v-else class="JxckKq_feedback">
            <div class="JxckKq_verdict" :class="result.correct ? 'JxckKq_verdictOk' : 'JxckKq_verdictBad'" role="status">
              <TmIcon :d="result.correct ? I.checkCircle : I.alertCircle" :size="22" />
              <span>{{ verdict }}</span>
            </div>
            <div v-if="result.detail.tip" class="vPEWJG_row">
              <button type="button" class="vPEWJG_button" :class="{ vPEWJG_saved: tipSaved }" :aria-pressed="!!tipSaved" title="Lưu mẹo để ôn lại ở trang Mẹo thi" @click="emit('saveTip')">
                <TmIcon :d="I.bookmark" :size="15" />{{ tipSaved ? 'Đã lưu mẹo' : 'Lưu mẹo' }}
              </button>
            </div>
            <div class="JxckKq_transcriptWrap">
              <ListenTranscript :lines="lines" :title="`Lời thoại & Giải thích Câu ${n}`" :answer="result.detail.answer">
                <AnswerInsight :detail="result.detail" />
              </ListenTranscript>
            </div>
          </div>
        </template>

        <!-- Chép chính tả không lộ đáp án nên làm trước khi chọn vẫn được, không tính bỏ qua -->
        <DictationPanel v-else-if="tab === 'dictation'" source="question" :id="q.id" :title="`Chép chính tả Câu ${n}`" :part="1" @back="tab = 'do'" />

        <template v-else>
          <!-- Lời thoại lộ đáp án: trước khi chọn thì cảnh báo, bấm "Vẫn xem" sẽ tính câu này là bỏ qua -->
          <div v-if="!result" class="JP3jZW_note" role="note">
            <span>Lời thoại có thể lộ đáp án. Nếu đang luyện nghe, hãy nghe và trả lời trước. Vẫn xem thì câu này tính là bỏ qua.</span>
            <button type="button" class="JP3jZW_backBtn" @click="tab = 'do'">Về làm bài</button>
            <button type="button" class="JP3jZW_backBtn" @click="emit('reveal')">Vẫn xem lời thoại</button>
          </div>
          <ListenTranscript v-else :lines="lines" :title="`Lời thoại tương tác Câu ${n}`" :answer="result.detail.answer" />
        </template>
      </div>
    </div>
  </div>
</template>
