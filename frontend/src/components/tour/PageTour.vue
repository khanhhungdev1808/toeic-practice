<script setup lang="ts">
import { computed, nextTick, onUnmounted, ref, shallowRef, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { activeTour } from '@/composables/useTour'
import { TOURS, type TourStep } from '@/lib/tours'
import { I } from '@/lib/tmIcons'

/** Hướng dẫn từng bước: tô sáng một phần của trang và giải thích nó (markup gốc _4qwFvq_*) */
const route = useRoute()
const router = useRouter()
const dialog = ref<HTMLDialogElement>()
const index = ref(0)
const side = ref<'right' | 'above' | 'below' | 'center'>('center')
const spot = ref<Record<string, string>>({})

// Chốt danh sách bước lúc mở: phần nào chưa có trên trang (chưa đủ dữ liệu) thì bỏ qua
const steps = shallowRef<TourStep[]>([])
const step = computed(() => steps.value[index.value])

const isShown = (selector: string) => [...document.querySelectorAll<HTMLElement>(selector)].find((el) => el.getClientRects().length)

/** Phần tử đầu tiên đang hiển thị (menu có hai bản: sidebar và thanh dưới, một bản bị ẩn) */
const findTarget = () => isShown(step.value!.target)

function place(scroll = false) {
  if (!step.value) return
  const el = findTarget()
  if (!el) return
  // Phần cao hơn nửa màn hình thì cuộn đầu phần đó lên, chừa chỗ bên dưới cho thẻ
  if (scroll) {
    const tall = el.getBoundingClientRect().height > innerHeight / 2
    el.scrollIntoView({ block: tall ? 'start' : 'center', behavior: 'instant' })
  }
  const r = el.getBoundingClientRect()
  const height = Math.min(r.height, innerHeight * 0.5) // vùng quá cao thì chỉ tô nửa trên màn hình
  spot.value = { '--spot-x': `${r.left}px`, '--spot-y': `${r.top}px`, '--spot-width': `${r.width}px`, '--spot-height': `${height}px` }
  if (r.width < 260 && r.right + 450 < innerWidth && r.left < 80) side.value = 'right'
  else if (innerHeight - r.top - height > 300) side.value = 'below'
  else if (r.top > 300) side.value = 'above'
  else side.value = 'center'
}

const replace = () => place()
function close() {
  activeTour.value = null
}
function go(delta: number) {
  if (index.value + delta >= steps.value.length) return close()
  index.value += delta
  place(true)
}
function visit() {
  const to = step.value!.visit!.to
  close()
  router.push(to)
}

watch(activeTour, async (name) => {
  removeEventListener('resize', replace)
  if (!name) {
    dialog.value?.close()
    steps.value = []
    return
  }
  steps.value = TOURS[name].filter((s) => isShown(s.target))
  index.value = 0
  await nextTick()
  // showModal: nằm trên cùng, giữ tiêu điểm bên trong, Esc để đóng
  dialog.value?.showModal()
  place(true)
  addEventListener('resize', replace)
})
watch(() => route.path, close)
onUnmounted(() => removeEventListener('resize', replace))
</script>

<template>
  <dialog v-if="step" ref="dialog" class="_4qwFvq_tour" data-page="true" :data-side="side" :style="spot" aria-label="Hướng dẫn sử dụng" aria-describedby="tour-copy" @cancel.prevent="close" @keydown.right="go(1)" @keydown.left="index && go(-1)">
    <div class="_4qwFvq_spot" aria-hidden="true" />
    <section class="_4qwFvq_card">
      <div class="_4qwFvq_body" aria-live="polite" aria-atomic="true">
        <div class="_4qwFvq_view" :style="{ backgroundImage: `url(/journey/${step.image}.svg)` }">
          <span class="_4qwFvq_place"><TmIcon :d="I.mapPin" :size="14" />{{ step.place }}</span>
          <span class="_4qwFvq_word"><b lang="en">{{ step.word[0] }}</b> · <span lang="vi">{{ step.word[1] }}</span></span>
          <span class="_4qwFvq_stamp" aria-hidden="true"><LogoMark :size="52" /></span>
        </div>
        <div id="tour-copy" class="_4qwFvq_copy">
          <div class="_4qwFvq_byline"><span>TOEIC Practice</span><span>Trạm {{ index + 1 }}/{{ steps.length }}</span></div>
          <div class="_4qwFvq_path" aria-hidden="true"><span v-for="(_, i) in steps" :key="i" :data-reached="i <= index" /></div>
          <h2>{{ step.title }}</h2>
          <p>{{ step.text }}</p>
        </div>
      </div>
      <button type="button" class="_4qwFvq_close" aria-label="Đóng hướng dẫn" @click="close"><TmIcon :d="I.x" :size="18" /></button>
      <div class="_4qwFvq_footer">
        <button type="button" class="_4qwFvq_back" aria-label="Quay lại" :disabled="index === 0" @click="go(-1)"><TmIcon :d="I.arrowLeft" :size="18" /></button>
        <button v-if="step.visit" type="button" class="_4qwFvq_visit" @click="visit">{{ step.visit.label }}</button>
        <span v-else />
        <button type="button" class="_4qwFvq_next" @click="go(1)">{{ index === steps.length - 1 ? 'Hoàn tất' : 'Tiếp theo' }} <TmIcon :d="I.arrowRight" :size="17" /></button>
      </div>
    </section>
  </dialog>
</template>
