<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { errorMessage } from '@/api/client'
import TmIcon from '@/components/tm/TmIcon.vue'
import { PARTS } from '@/lib/places'
import { feasibility, savePlan, type PlanSettings, type StudyPlan } from '@/lib/studyPlan'
import { I } from '@/lib/tmIcons'

/** Form "Chỉnh sửa lộ trình học" (markup gốc ZYEe4a_formCard) */
const props = defineProps<{ settings: PlanSettings; estimate: number }>()
const emit = defineEmits<{ saved: [plan: StudyPlan]; cancel: [] }>()

const TARGETS = [450, 550, 650, 750, 850, 990]
const form = reactive({
  current_score: props.settings.current_score ?? ('' as number | ''),
  target_score: props.settings.target_score,
  daily_minutes: props.settings.daily_minutes,
  exam_date: props.settings.exam_date ?? '',
  days_per_week: props.settings.days_per_week,
  priority_parts: [...props.settings.priority_parts],
})
const saving = ref(false)
const error = ref('')

const isoIn = (days: number) => {
  const d = new Date(Date.now() + days * 86400000)
  return [d.getFullYear(), d.getMonth() + 1, d.getDate()].map((x) => String(x).padStart(2, '0')).join('-')
}
function quickDate(e: Event) {
  const days = Number((e.target as HTMLSelectElement).value)
  if (days) form.exam_date = isoIn(days)
}
function togglePart(p: number) {
  const i = form.priority_parts.indexOf(p)
  if (i >= 0) form.priority_parts.splice(i, 1)
  else if (form.priority_parts.length < 3) form.priority_parts.push(p)
}

const warning = computed(() => {
  const days = form.exam_date ? Math.ceil((+new Date(form.exam_date) - Date.now()) / 86400000) : 30
  return feasibility(Number(form.current_score) || props.estimate, form.target_score, Math.round((Math.max(1, days) * form.days_per_week) / 7), form.daily_minutes)
})

async function submit() {
  saving.value = true
  error.value = ''
  try {
    emit('saved', await savePlan({ ...form, current_score: form.current_score === '' ? null : Number(form.current_score), exam_date: form.exam_date || null }))
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <form class="ZYEe4a_formCard" @submit.prevent="submit">
    <div class="ZYEe4a_formHeader">
      <span class="ZYEe4a_eyebrow"><TmIcon :d="I.compass" :size="16" /> Hành trình TOEIC</span>
      <div><h1 class="ZYEe4a_formTitle">Chỉnh sửa lộ trình học</h1></div>
      <p class="ZYEe4a_formSubtitle">Điều chỉnh mục tiêu và thời gian học mà không làm mất các ngày bạn đã hoàn thành.</p>
    </div>

    <div class="ZYEe4a_fieldGroup">
      <label class="ZYEe4a_fieldLabel" for="plan-current">Điểm hiện tại (Listening &amp; Reading)</label>
      <input id="plan-current" v-model="form.current_score" class="ZYEe4a_numberInput" type="number" min="10" max="990" step="5" placeholder="Chưa nhập" />
      <div style="font-size: 0.85rem; color: var(--text-secondary)">
        Để trống thì lộ trình dùng điểm dự đoán, chưa có thì tạm đoán 450.
      </div>
    </div>

    <div class="ZYEe4a_fieldGroup">
      <span class="ZYEe4a_fieldLabel">Điểm mục tiêu</span>
      <div class="ZYEe4a_pillsRow">
        <button v-for="t in TARGETS" :key="t" type="button" class="ZYEe4a_pillBtn" :class="{ ZYEe4a_selectedPill: form.target_score === t }" :aria-pressed="form.target_score === t" @click="form.target_score = t">{{ t }}{{ t < 990 ? '+' : '' }} Điểm</button>
      </div>
    </div>

    <details class="ZYEe4a_priorities">
      <summary>Phần thi ưu tiên <span>{{ form.priority_parts.length ? form.priority_parts.map((p) => `Part ${p}`).join(', ') : 'Chưa chọn' }}</span></summary>
      <p class="ZYEe4a_supplementNote">Chọn tối đa 3 phần cần tập trung luyện.</p>
      <div class="ZYEe4a_partPillsGrid">
        <button v-for="p in PARTS" :key="p.part" type="button" class="ZYEe4a_partPillBtn" :class="{ ZYEe4a_partPillActive: form.priority_parts.includes(p.part) }" :aria-pressed="form.priority_parts.includes(p.part)" @click="togglePart(p.part)">
          <div class="ZYEe4a_partPillHeader"><span class="ZYEe4a_partPillName">Part {{ p.part }}: {{ p.name }}</span><TmIcon v-if="form.priority_parts.includes(p.part)" :d="I.check" :size="16" /></div>
          <span class="ZYEe4a_partPillDesc">{{ p.desc }}</span>
        </button>
      </div>
    </details>

    <div class="ZYEe4a_fieldGroup">
      <label class="ZYEe4a_fieldLabel" for="plan-date">Ngày thi</label>
      <input id="plan-date" v-model="form.exam_date" class="ZYEe4a_numberInput" type="date" :min="isoIn(0)" />
      <select class="ZYEe4a_numberInput" aria-label="Chọn nhanh ngày thi" @change="quickDate">
        <option value="">Chọn nhanh ngày thi</option>
        <option v-for="d in [15, 30, 60, 90]" :key="d" :value="d">Thi sau {{ d }} ngày</option>
      </select>
      <div style="font-size: 0.85rem; color: var(--text-secondary)">Không chọn ngày thi thì lộ trình dài 30 ngày.</div>
    </div>

    <div class="ZYEe4a_paceFields">
      <label class="ZYEe4a_fieldGroup">
        <span class="ZYEe4a_fieldLabel">Thời gian mỗi ngày</span>
        <select v-model.number="form.daily_minutes" class="ZYEe4a_numberInput"><option v-for="m in [15, 30, 45, 60, 90]" :key="m" :value="m">{{ m }} phút</option></select>
      </label>
      <label class="ZYEe4a_fieldGroup">
        <span class="ZYEe4a_fieldLabel">Nhịp học mỗi tuần</span>
        <select v-model.number="form.days_per_week" class="ZYEe4a_numberInput">
          <option :value="7">7 ngày · Học đều</option>
          <option :value="6">6 ngày · Nghỉ CN</option>
          <option :value="5">5 ngày · Nghỉ T7–CN</option>
        </select>
      </label>
    </div>

    <div v-if="warning" role="status" style="margin-bottom: 16px; padding: 12px 14px; border-radius: 12px; border: 1px solid var(--warning-border, rgba(245, 158, 11, 0.35))">
      <p style="margin: 0; font-size: 0.86rem; line-height: 1.45">{{ warning.text }}</p>
    </div>
    <p v-if="error" class="_4cx38G_empty">{{ error }}</p>

    <div class="ZYEe4a_formActions">
      <button type="submit" class="ZYEe4a_generateBtn" :disabled="saving"><TmIcon :d="I.sparkles" :size="20" /> {{ saving ? 'Đang lưu…' : 'Lưu thay đổi & cập nhật lộ trình' }}</button>
      <button type="button" class="ZYEe4a_cancelEditBtn" @click="emit('cancel')">Hủy bỏ &amp; quay lại lộ trình hiện tại</button>
    </div>
  </form>
</template>
