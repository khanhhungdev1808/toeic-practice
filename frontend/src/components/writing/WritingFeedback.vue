<script setup lang="ts">
import TmIcon from '@/components/tm/TmIcon.vue'
import type { WritingFeedback } from '@/api/types'
import { I } from '@/lib/tmIcons'

/** Nhận xét của AI, dựng theo khung "Xem mẫu chấm bài viết" (gzIYeG_*) của trang gốc */
defineProps<{ feedback: WritingFeedback; label: string; images?: (string | null)[] }>()
</script>

<template>
  <div class="gzIYeG_panel">
    <div class="gzIYeG_panelHead">
      <span class="gzIYeG_taskLabel">{{ label }}</span>
      <span class="gzIYeG_scorePill"><b>{{ feedback.score }}/{{ feedback.max }}</b> · {{ feedback.level }}</span>
    </div>
    <p class="gzIYeG_summary">{{ feedback.summary }}</p>

    <ol v-if="feedback.items.length" class="FARPzq_itemResults">
      <li v-for="it in feedback.items" :key="it.index" class="FARPzq_itemResult">
        <img v-if="images?.[it.index - 1]" class="FARPzq_itemThumb" :src="images[it.index - 1]!" alt="" />
        <div class="FARPzq_itemBody">
          <div class="FARPzq_itemHead">
            <span>Câu {{ it.index }}</span>
            <span class="FARPzq_itemScore">{{ it.score }}/3</span>
          </div>
          <p class="FARPzq_correctedLine" lang="en">{{ it.corrected }}</p>
          <p class="FARPzq_itemComment">{{ it.comment }}</p>
        </div>
      </li>
    </ol>

    <ul v-if="feedback.fixes.length" class="gzIYeG_fixList">
      <li v-for="(f, i) in feedback.fixes" :key="i" class="gzIYeG_fixCard">
        <p class="gzIYeG_before" lang="en"><span class="gzIYeG_fixTag">Câu gốc</span>{{ f.before }}</p>
        <p class="gzIYeG_after" lang="en"><span class="gzIYeG_fixTagGood">Câu sửa</span>{{ f.after }}</p>
        <p class="gzIYeG_note">{{ f.note }}</p>
      </li>
    </ul>
    <p v-if="feedback.tip" class="gzIYeG_tip"><TmIcon :d="I.tip" :size="16" /><span>{{ feedback.tip }}</span></p>
  </div>
</template>
