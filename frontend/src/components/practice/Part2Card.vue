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
 * Màn một câu Part 2 (Hỏi – Đáp), dựng theo markup gốc fwTVeG_*.
 * Giống bản gốc: 3 ô A/B/C mờ (fwTVeG_awaitingAudio) cho tới khi audio bắt đầu phát, vì Part 2
 * không in chữ trong đề, chọn khi chưa nghe là đoán mò. `heard` do màn cha giữ để phím tắt cũng tuân theo.
 * Sau khi chọn: dòng kết quả trượt vào (fwTVeG_slideIn), bảng lời thoại + bản dịch hiện bằng fwTVeG_panelEnter.
 */
const props = defineProps<{ q: Question; n: number; result?: RunResult; heard: boolean; tipSaved?: boolean; autoplay?: boolean }>()
const emit = defineEmits<{ choose: [label: string]; reveal: []; heard: []; saveTip: [] }>()

const tab = ref<'do' | 'dictation' | 'transcript'>('do')
// Màn cha giữ nguyên component khi sang câu (để nút đáp án chuyển màu mượt về trạng thái chưa chọn, như bản gốc),
// nên tự đưa tab về "Làm bài" mỗi khi đổi câu
watch(() => props.q.id, () => (tab.value = 'do'))
const texts = computed(() => optionTexts(props.result?.detail.transcript))
const lines = computed(() => parseTranscript(props.result?.detail.transcript, props.result?.detail.translation))

function state(label: string) {
  const r = props.result
  if (!r) return ''
  if (label === r.detail.answer) return 'fwTVeG_correct'
  return label === r.selected ? 'fwTVeG_incorrect' : 'fwTVeG_dimmed'
}
const verdict = computed(() => {
  const r = props.result!
  if (r.correct) return 'Chính xác!'
  return r.selected ? `Chưa đúng · đáp án là ${r.detail.answer}` : `Bỏ qua · đáp án là ${r.detail.answer}`
})
</script>

<template>
  <div class="fwTVeG_workspace">
    <div class="fwTVeG_card">
      <div class="fwTVeG_chipRow">
        <span v-if="result && q.category" class="fwTVeG_chipType">{{ catLabel(q.category) }}</span>
        <BookmarkButton :question-id="q.id" />
      </div>
      <div class="fwTVeG_modeTabsContainer" role="group" aria-label="Chế độ luyện">
        <button type="button" :aria-pressed="tab === 'do'" class="fwTVeG_modeTabBtn" :class="{ fwTVeG_activeModeTab: tab === 'do' }" @click="tab = 'do'">
          <TmIcon :d="I.trophy" :size="16" /> Làm bài
        </button>
        <button type="button" :aria-pressed="tab === 'dictation'" class="fwTVeG_modeTabBtn" :class="{ fwTVeG_activeModeTab: tab === 'dictation' }" @click="tab = 'dictation'">
            <TmIcon :d="I.headphones" :size="16" /> Chép chính tả
          </button>
          <button type="button" :aria-pressed="tab === 'transcript'" class="fwTVeG_modeTabBtn" :class="{ fwTVeG_activeModeTab: tab === 'transcript' }" @click="tab = 'transcript'">
          <TmIcon :d="I.fileText" :size="16" /> Xem lời thoại
        </button>
      </div>

      <template v-if="tab === 'do'">
        <p class="fwTVeG_promptHint">Nghe câu hỏi và 3 câu đáp, chọn câu đáp hợp lý nhất.</p>
        <TmAudio v-if="q.audio_url" :key="q.audio_url" :src="q.audio_url" :title="`Audio Câu ${n}`" hotkeys :autoplay="autoplay" @play="emit('heard')" />
        <p v-if="!result && !heard" class="fwTVeG_listenFirstHint" role="note">Nghe audio trước rồi hãy chọn đáp án nhé. Các lựa chọn sẽ sáng lên khi audio bắt đầu phát.</p>
        <div
          class="fwTVeG_optionsGrid" :class="result ? [] : ['fwTVeG_spokenOnly', { fwTVeG_awaitingAudio: !heard }]"
          :data-awaiting-audio="!result && !heard ? 'true' : undefined"
        >
          <button
            v-for="c in q.choices" :key="c.label" type="button" class="fwTVeG_optionBtn" :class="state(c.label)"
            :aria-pressed="result?.selected === c.label" :aria-label="`Đáp án ${c.label}`" :disabled="!!result || !heard"
            @click="emit('choose', c.label)"
          >
            <span class="fwTVeG_optionLetter Z6gZxG_letter">{{ c.label }}</span>
            <span class="fwTVeG_optionText">{{ result ? texts[c.label] ?? `(${c.label})` : `Đáp án ${c.label}` }}</span>
            <TmIcon v-if="state(c.label) === 'fwTVeG_correct'" :d="I.checkCircle" :size="18" />
            <TmIcon v-else-if="state(c.label) === 'fwTVeG_incorrect'" :d="I.x" :size="18" />
          </button>
        </div>
        <template v-if="result">
          <div class="fwTVeG_resultLine" :class="result.correct ? 'fwTVeG_resultOk' : 'fwTVeG_resultBad'" role="status">
            <TmIcon :d="result.correct ? I.checkCircle : I.alertCircle" :size="18" />
            <span>{{ verdict }}</span>
          </div>
          <div v-if="result.detail.tip" class="vPEWJG_row">
            <button type="button" class="vPEWJG_button" :class="{ vPEWJG_saved: tipSaved }" :aria-pressed="!!tipSaved" title="Lưu mẹo để ôn lại ở trang Mẹo thi" @click="emit('saveTip')">
              <TmIcon :d="I.bookmark" :size="15" />{{ tipSaved ? 'Đã lưu mẹo' : 'Lưu mẹo' }}
            </button>
          </div>
        </template>
        <div v-else class="fwTVeG_guidance">
          <TmIcon :d="I.tip" :size="18" />
          <p>
            <b>Chiến thuật:</b> tập trung 3 từ đầu (Who/When/Where hoặc Do/Did/Have), tránh bẫy lặp từ và lưu ý câu trả lời gián tiếp.<span class="fwTVeG_kbdHint"> Phím tắt: A, B, C để chọn, Enter để tiếp tục.</span>
          </p>
        </div>
      </template>

      <!-- Chép chính tả không lộ đáp án nên làm trước khi chọn vẫn được, không tính bỏ qua -->
        <DictationPanel v-else-if="tab === 'dictation'" source="question" :id="q.id" :title="`Chép chính tả Câu ${n}`" :part="2" @back="tab = 'do'" />

        <template v-else>
        <div v-if="!result" class="JP3jZW_note" role="note">
          <span>Lời thoại có thể lộ đáp án. Nếu đang luyện nghe, hãy nghe và trả lời trước. Vẫn xem thì câu này tính là bỏ qua.</span>
          <button type="button" class="JP3jZW_backBtn" @click="tab = 'do'">Về làm bài</button>
          <button type="button" class="JP3jZW_backBtn" @click="emit('reveal')">Vẫn xem lời thoại</button>
        </div>
        <ListenTranscript v-else :lines="lines" :title="`Lời thoại tương tác Câu ${n}`" :answer="result.detail.answer" option-word="Đáp án" />
      </template>
    </div>

    <div v-if="result && tab === 'do'" class="fwTVeG_panel fwTVeG_panelEnter">
      <ListenTranscript :lines="lines" :title="`Lời thoại & Giải thích Câu ${n}`" :answer="result.detail.answer" option-word="Đáp án">
        <AnswerInsight :detail="result.detail" />
      </ListenTranscript>
    </div>
  </div>
</template>
