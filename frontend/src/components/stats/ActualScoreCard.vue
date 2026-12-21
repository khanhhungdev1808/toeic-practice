<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { api, errorMessage } from '@/api/client'
import type { ActualScore, PredictionAccuracy } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { todayKey } from '@/lib/daily'
import { I } from '@/lib/tmIcons'

/**
 * Khối "Điểm thi TOEIC thật" (markup _4_E52G_* của trang gốc): nhập điểm thật,
 * xem điểm thật lệch bao nhiêu so với dự đoán (bài thi thử gần nhất trước ngày thi).
 */
const scores = ref<ActualScore[]>([])
const accuracy = ref<PredictionAccuracy | null>(null)
const form = reactive({ exam_date: '', total_score: '', listening_score: '', reading_score: '' })
const saving = ref(false)
const error = ref<string | null>(null)
const today = todayKey()

async function load() {
  const { data } = await api.get('/me/actual-scores')
  scores.value = data.data
  accuracy.value = data.accuracy
}
onMounted(() => load().catch((e) => (error.value = errorMessage(e))))

// v-model của input number có thể trả về số hoặc chuỗi rỗng
const num = (v: string | number) => (v === '' || v === null ? null : Number(v))
async function save() {
  saving.value = true
  error.value = null
  try {
    await api.post('/me/actual-scores', {
      exam_date: form.exam_date,
      total_score: num(form.total_score),
      listening_score: num(form.listening_score),
      reading_score: num(form.reading_score),
    })
    Object.assign(form, { exam_date: '', total_score: '', listening_score: '', reading_score: '' })
    await load()
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    saving.value = false
  }
}
async function remove(s: ActualScore) {
  await api.delete(`/me/actual-scores/${s.id}`)
  scores.value = scores.value.filter((x) => x.id !== s.id)
}
// Tự điền tổng khi đã nhập đủ Nghe và Đọc
function fillTotal() {
  if (form.listening_score && form.reading_score) form.total_score = String(Number(form.listening_score) + Number(form.reading_score))
}
const fmtDate = (d: string) => new Date(d).toLocaleDateString('vi-VN')
const diffText = (d: number) => (d === 0 ? 'đúng bằng dự đoán' : d > 0 ? `cao hơn dự đoán ${d} điểm` : `thấp hơn dự đoán ${-d} điểm`)
</script>

<template>
  <section id="actual-score" class="_4_E52G_card">
    <div class="_4_E52G_header">
      <TmIcon class="_4_E52G_icon" :d="I.award" :size="20" />
      <h2 class="_4_E52G_title">Điểm thi TOEIC thật</h2>
    </div>
    <p class="_4_E52G_desc">Điểm thật là bằng chứng duy nhất cho biết dự đoán của app có đúng không. App so điểm bạn nhập với bài thi thử gần nhất trước ngày thi.</p>

    <form class="_4_E52G_form" @submit.prevent="save">
      <label class="_4_E52G_field"><span>Ngày thi</span><input v-model="form.exam_date" class="_4_E52G_input" :max="today" required type="date" /></label>
      <label class="_4_E52G_field"><span>Tổng điểm</span><input v-model="form.total_score" inputmode="numeric" min="10" max="990" step="5" placeholder="Ví dụ 655" class="_4_E52G_input" required type="number" /></label>
      <label class="_4_E52G_field"><span>Nghe (nếu có)</span><input v-model="form.listening_score" inputmode="numeric" min="5" max="495" step="5" class="_4_E52G_input" type="number" @change="fillTotal" /></label>
      <label class="_4_E52G_field"><span>Đọc (nếu có)</span><input v-model="form.reading_score" inputmode="numeric" min="5" max="495" step="5" class="_4_E52G_input" type="number" @change="fillTotal" /></label>
      <button type="submit" class="btn-primary btn-sm" :disabled="saving">{{ saving ? 'Đang lưu…' : 'Lưu điểm' }}</button>
    </form>
    <p v-if="error" class="_4_E52G_error">{{ error }}</p>
    <p class="_4_E52G_hint">Nhập lại cùng một ngày thi sẽ sửa điểm; dự đoán lưu lúc đầu được giữ nguyên.</p>

    <ul v-if="scores.length" class="_4_E52G_list">
      <li v-for="s in scores" :key="s.id" class="_4_E52G_item">
        <div class="_4_E52G_itemHead">
          <strong>{{ s.total_score }} điểm · {{ fmtDate(s.exam_date) }}</strong>
          <button type="button" class="mjCUuq_tableActionBtn" @click="remove(s)">Xoá</button>
        </div>
        <p class="_4_E52G_itemMeta">
          <template v-if="s.listening_score">Nghe {{ s.listening_score }} · Đọc {{ s.reading_score }} · </template>
          <template v-if="s.difference !== null">Dự đoán {{ s.predicted_score }}, thi thật {{ diffText(s.difference) }}.</template>
          <template v-else>Chưa có bài thi thử đủ Nghe + Đọc trước ngày thi nên chưa so được.</template>
        </p>
      </li>
    </ul>

    <div v-if="accuracy" class="_4_E52G_public">
      <h3 class="_4_E52G_subtitle">Độ chính xác dự đoán của app</h3>
      <p v-if="accuracy.mean_abs_error !== null" class="_4_E52G_itemMeta">
        Trên {{ accuracy.sample }} người báo điểm thật, dự đoán lệch trung bình {{ accuracy.mean_abs_error }} điểm.
      </p>
      <p v-else class="_4_E52G_itemMeta">
        Mới có {{ accuracy.sample }}/{{ accuracy.min_sample }} người báo điểm thật kèm dự đoán. Chưa đủ để công bố độ chính xác, vì mẫu nhỏ có thể cho con số sai lệch.
      </p>
    </div>
  </section>
</template>
