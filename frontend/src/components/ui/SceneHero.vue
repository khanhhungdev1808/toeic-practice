<script setup lang="ts">
import { MapPin } from 'lucide-vue-next'

/**
 * Banner có tranh minh hoạ, 3 kiểu:
 * - fade: nền xanh bạc hà nhạt, tranh bên phải mờ dần sang trái
 * - dark: nền xanh đậm, chữ trắng
 * - postcard: bưu thiếp giấy kem, viền thư máy bay, tranh có mép đục lỗ, ghim địa danh, con tem
 */
withDefaults(defineProps<{
  img: string
  variant?: 'fade' | 'dark' | 'postcard'
  place?: string     // ghim địa danh trên tranh (postcard)
  badge?: string     // nhãn kiểu tấm biển trên tranh (fade): "HỘI AN"
  badgeNote?: string
  imgPos?: string
  minH?: string
}>(), { variant: 'fade', imgPos: 'center', minH: '300px' })
</script>

<template>
  <section
    class="relative overflow-hidden rounded-[2rem] border"
    :class="{
      'border-border bg-gradient-to-br from-[#dcefe8] via-[#eef6f2] to-white': variant === 'fade',
      'border-transparent bg-teal-deep text-white': variant === 'dark',
      'border-border bg-paper shadow-[var(--shadow-soft)]': variant === 'postcard',
    }"
    :style="{ minHeight: minH }"
  >
    <!-- Tranh -->
    <div
      class="absolute inset-y-0 right-0 hidden sm:block"
      :class="variant === 'postcard' ? 'w-[43%]' : 'w-[62%]'"
    >
      <img :src="img" alt="" class="size-full object-cover" :class="variant !== 'postcard' ? 'scene-fade' : ''" :style="{ objectPosition: imgPos }" />
      <div v-if="variant === 'dark'" class="absolute inset-0 bg-gradient-to-r from-teal-deep via-teal-deep/40 to-transparent" />
      <!-- mép đục lỗ của bưu thiếp -->
      <div v-if="variant === 'postcard'" class="perforation absolute inset-y-0 -left-1.5 w-3" />
      <span v-if="place" class="absolute top-4 left-5 flex items-center gap-1.5 rounded-xl bg-surface/95 px-3 py-1.5 text-[15px] font-bold text-fg shadow-sm">
        <MapPin class="size-4 text-accent-dark" />{{ place }}
      </span>
      <!-- con tem góc phải -->
      <div v-if="variant === 'postcard'" class="absolute top-4 right-5 rotate-6">
        <div class="stamp size-16 overflow-hidden"><img :src="img" alt="" class="size-full rounded-sm object-cover" /></div>
        <span class="absolute -bottom-2 -left-4 size-10 rounded-full border-2 border-accent-dark/60" />
      </div>
      <!-- tấm biển địa danh -->
      <div v-if="badge" class="absolute right-6 bottom-6 -rotate-3 rounded-xl border-2 border-[#c2410c]/30 bg-[#fffaf0] px-5 py-2.5 text-center shadow-lg">
        <p class="text-xl font-extrabold tracking-wider text-accent-dark">{{ badge }}</p>
        <p v-if="badgeNote" class="text-sm font-semibold text-accent-dark/80">{{ badgeNote }}</p>
      </div>
      <div class="absolute right-5 bottom-5"><slot name="corner" /></div>
    </div>

    <div v-if="variant === 'postcard'" class="airmail absolute inset-x-0 top-0 h-1.5 sm:right-[43%]" />
    <!-- màn hình nhỏ: tranh thành một dải trên đầu -->
    <img :src="img" alt="" class="h-36 w-full object-cover sm:hidden" :style="{ objectPosition: imgPos }" />

    <div class="relative flex h-full flex-col justify-center p-7 sm:max-w-[60%] sm:p-10" :style="{ minHeight: minH }">
      <slot />
    </div>
  </section>
</template>

<style scoped>
/* tranh mờ dần ở mép trái để hoà vào nền */
.scene-fade {
  mask-image: linear-gradient(to right, transparent 0%, #000 38%);
}
.perforation {
  background: radial-gradient(circle at center, var(--color-paper) 4.5px, transparent 5px) 0 0 / 12px 14px repeat-y;
}
</style>
