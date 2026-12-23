<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import PartLanding from './practice/PartLanding.vue'
import PartRun from './practice/PartRun.vue'

/**
 * /luyen-tap/part/:part
 * - Không có tham số: trang Part (chọn chuyên đề).
 * - ?category=... | ?mode=mix | ?size=... | ?test=slug: màn làm bài.
 * Tách hai component để mỗi file làm một việc; `:key` buộc tạo lại khi đổi Part hoặc chuyên đề (vd. chọn chuyên đề khác từ thanh lệnh).
 */
const route = useRoute()
const part = computed(() => Number(route.params.part))
const running = computed(() => !!(route.query.category || route.query.mode || route.query.size || route.query.test))
</script>

<template>
  <PartRun v-if="running" :key="`run-${part}-${route.query.category ?? ''}`" :part="part" />
  <PartLanding v-else :key="`land-${part}`" :part="part" />
</template>
