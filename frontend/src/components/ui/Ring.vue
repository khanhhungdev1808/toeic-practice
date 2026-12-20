<script setup lang="ts">
import { computed } from 'vue'

/** Vòng tròn tiến độ (SVG): value/max */
const props = withDefaults(defineProps<{ value: number; max: number; size?: number; stroke?: number }>(), { size: 84, stroke: 8 })
const r = computed(() => (props.size - props.stroke) / 2)
const c = computed(() => 2 * Math.PI * r.value)
const pct = computed(() => (props.max ? Math.min(1, props.value / props.max) : 0))
</script>

<template>
  <div class="relative grid shrink-0 place-items-center" :style="{ width: `${size}px`, height: `${size}px` }">
    <svg :width="size" :height="size" class="-rotate-90">
      <circle :cx="size / 2" :cy="size / 2" :r="r" fill="none" stroke="#e2f2ed" :stroke-width="stroke" />
      <circle :cx="size / 2" :cy="size / 2" :r="r" fill="none" stroke="#0f766e" :stroke-width="stroke" stroke-linecap="round"
        :stroke-dasharray="c" :stroke-dashoffset="c * (1 - pct)" class="transition-all duration-700" />
    </svg>
    <div class="absolute text-center leading-none"><slot><b class="text-xl">{{ value }}</b><span class="text-sm text-fg2">/{{ max }}</span></slot></div>
  </div>
</template>
