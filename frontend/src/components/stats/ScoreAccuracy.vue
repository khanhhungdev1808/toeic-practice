<script setup lang="ts">
import { ref } from 'vue'
import { api } from '@/api/client'
import type { PredictionAccuracy } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'

/** "Điểm ước lượng sát thi thật cỡ nào?" ở phòng chờ thi (markup Wfc0NG_* của trang gốc). Chỉ gọi API khi mở. */
const open = ref(false)
const acc = ref<PredictionAccuracy | null>(null)
async function toggle() {
  open.value = !open.value
  if (open.value && !acc.value) acc.value = (await api.get('/score/accuracy')).data
}
</script>

<template>
  <div class="Wfc0NG_wrap Wfc0NG_inline">
    <button type="button" class="Wfc0NG_trigger" :aria-expanded="open" @click="toggle">
      <TmIcon class="Wfc0NG_icon" :d="I.target" :size="16" />
      <span class="Wfc0NG_triggerText">Điểm ước lượng sát thi thật cỡ nào?</span>
      <TmIcon :d="I.chevronDown" :size="16" :class="open ? 'Wfc0NG_chevronOpen' : 'Wfc0NG_chevron'" />
    </button>
    <div v-if="open" class="Wfc0NG_panel">
      <p class="Wfc0NG_lead">
        Điểm thang 990 quy đổi từ số câu đúng của từng phần Nghe và Đọc. <strong>ETS không công bố bảng quy đổi cố định</strong>, nên điểm thi thật có thể khác.
      </p>
      <p v-if="acc?.mean_abs_error != null" class="Wfc0NG_note">
        Từ {{ acc.sample }} người đã nhập điểm thi thật, dự đoán của app lệch trung bình <strong>{{ acc.mean_abs_error }} điểm</strong>.
      </p>
      <p v-else-if="acc" class="Wfc0NG_note">
        Mới có {{ acc.sample }}/{{ acc.min_sample }} người nhập điểm thi thật, chưa đủ để tính độ chính xác.
        Thi xong, bạn nhập điểm ở <RouterLink class="Wfc0NG_link" to="/tien-do">Tiến độ</RouterLink> để giúp đo lại.
      </p>
    </div>
  </div>
</template>
