<script setup lang="ts">
import ReportButton from '@/components/ReportButton.vue'
import type { QuestionDetail } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'

/**
 * Khối "Vì sao chọn X?" + "Xem lời giải đầy đủ" (IDeLyq_*), dùng chung cho các màn luyện.
 * Không có lời giải ngắn thì mở sẵn phần đầy đủ để người học không phải bấm thêm.
 */
defineProps<{ detail: QuestionDetail }>()
</script>

<template>
  <div class="IDeLyq_insight" data-answer-insight="true">
    <div v-if="detail.explanation" class="IDeLyq_reason">
      <strong class="IDeLyq_label">Vì sao chọn {{ detail.answer }}?</strong>
      <div style="white-space: pre-line">{{ detail.explanation }}</div>
    </div>
    <details v-if="detail.tip || detail.vocabulary" class="IDeLyq_more" :open="!detail.explanation">
      <summary>Xem lời giải đầy đủ<TmIcon :d="I.chevronDown" /></summary>
      <div class="IDeLyq_sections">
        <div v-if="detail.tip"><b>Mẹo giải nhanh:</b> {{ detail.tip }}</div>
        <div v-if="detail.vocabulary"><b>Từ vựng ăn điểm:</b> {{ detail.vocabulary }}</div>
      </div>
    </details>
    <ReportButton :key="detail.id" :question-id="detail.id" />
  </div>
</template>
