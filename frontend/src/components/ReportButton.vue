<script setup lang="ts">
import { ref } from 'vue'
import { api, errorMessage } from '@/api/client'
import { useAuthStore } from '@/stores/auth'

/** "Báo lỗi câu này" dưới lời giải. Chỉ người học đã đăng nhập mới thấy. */
const props = defineProps<{ questionId: number }>()
const auth = useAuthStore()
const reasons = [
  { k: 'answer', label: 'Sai đáp án' },
  { k: 'media', label: 'Lỗi audio hoặc ảnh' },
  { k: 'text', label: 'Sai chữ, sai lời giải' },
  { k: 'other', label: 'Lỗi khác' },
]
const open = ref(false)
const reason = ref('answer')
const note = ref('')
const state = ref<'idle' | 'sending' | 'sent'>('idle')
const error = ref('')

async function send() {
  state.value = 'sending'
  error.value = ''
  try {
    await api.post(`/questions/${props.questionId}/report`, { reason: reason.value, note: note.value || null })
    state.value = 'sent'
  } catch (e) {
    state.value = 'idle'
    error.value = errorMessage(e)
  }
}
</script>

<template>
  <div v-if="auth.isLoggedIn && !auth.isAdmin" class="mt-2 text-sm">
    <p v-if="state === 'sent'" role="status" class="text-emerald-700">Đã gửi báo lỗi, cảm ơn bạn.</p>
    <button v-else-if="!open" type="button" class="text-fg2 underline" @click="open = true">Báo lỗi câu này</button>
    <form v-else class="flex flex-wrap items-center gap-2" @submit.prevent="send">
      <select v-model="reason" class="field !w-auto !py-1" aria-label="Loại lỗi">
        <option v-for="r in reasons" :key="r.k" :value="r.k">{{ r.label }}</option>
      </select>
      <input v-model="note" class="field !w-56 !py-1" maxlength="500" placeholder="Ghi chú (không bắt buộc)" aria-label="Ghi chú" />
      <button class="btn-teal !py-1" :disabled="state === 'sending'">Gửi</button>
      <button type="button" class="text-fg2" @click="open = false">Hủy</button>
      <p v-if="error" class="w-full text-rose-600">{{ error }}</p>
    </form>
  </div>
</template>
