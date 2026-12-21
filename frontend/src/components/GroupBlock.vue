<script setup lang="ts">
import { computed } from 'vue'
import type { QuestionGroup } from '@/api/types'

/**
 * Phần dùng chung của một nhóm câu: audio (Part 3, 4), ảnh/biểu đồ, đoạn văn (Part 6, 7).
 * Khi xem lại bài (có transcript) thì hiện thêm lời thoại và bản dịch.
 */
const props = defineProps<{ group: QuestionGroup; range?: string }>()

// Part 7 nhiều đoạn văn được ngăn bởi dòng "---"
const passages = computed(() => (props.group.passage ?? '').split(/\n-{3,}\n/).filter(Boolean))
</script>

<template>
  <div class="space-y-4 rounded-3xl border border-border bg-paper p-5 sm:p-6">
    <p v-if="range" class="eyebrow">Part {{ group.part }} · {{ range }}</p>
    <audio v-if="group.audio_url" :key="group.audio_url" :src="group.audio_url" controls class="w-full" />
    <!-- Ảnh văn bản Part 7 thường cao và nhiều chữ: bấm để mở cỡ gốc ở tab mới -->
    <a v-if="group.image_url" :href="group.image_url" target="_blank" rel="noopener" class="block max-w-2xl cursor-zoom-in" title="Bấm để xem ảnh cỡ lớn">
      <!-- w-full: ảnh SVG (biểu đồ Part 3, 4) không có kích thước sẵn, nếu không đặt chiều rộng sẽ bị thu rất nhỏ -->
      <img :src="group.image_url" alt="" class="h-auto max-h-[32rem] w-full rounded-2xl border border-border bg-surface object-contain object-left" />
      <span class="mt-1 block text-xs text-fg2">Bấm vào ảnh để phóng to</span>
    </a>
    <div v-for="(p, i) in passages" :key="i" class="rounded-2xl border border-border bg-surface p-5 text-[15px] leading-relaxed whitespace-pre-line">{{ p }}</div>
    <details v-if="group.transcript" class="rounded-2xl border border-border bg-surface p-4 text-sm">
      <summary class="cursor-pointer font-semibold">Lời thoại (transcript)</summary>
      <p class="mt-2 whitespace-pre-line">{{ group.transcript }}</p>
    </details>
    <details v-if="group.translation" class="rounded-2xl border border-border bg-surface p-4 text-sm">
      <summary class="cursor-pointer font-semibold">Bản dịch</summary>
      <p class="mt-2 whitespace-pre-line">{{ group.translation }}</p>
    </details>
  </div>
</template>
