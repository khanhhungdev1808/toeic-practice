<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { errorMessage } from '@/api/client'
import AuthShell from '@/components/AuthShell.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const form = reactive({ name: '', email: '', password: '', password_confirmation: '' })
const error = ref('')
const loading = ref(false)

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await auth.register(form)
    router.push('/hom-nay')
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthShell eyebrow="Đăng ký" title="Lấy vé lên đường" subtitle="Tạo tài khoản miễn phí để lưu tiến độ và bắt đầu hành trình TOEIC.">
    <form @submit.prevent="submit">
      <p v-if="error" class="aydn6q_errorBox">{{ error }}</p>
      <label class="auth-field">Họ tên
        <input v-model="form.name" required autocomplete="name" />
      </label>
      <label class="auth-field">Email
        <input v-model="form.email" type="email" required autocomplete="email" placeholder="ban@example.com" />
      </label>
      <div class="auth-row">
        <label class="auth-field">Mật khẩu (≥ 8 ký tự)
          <input v-model="form.password" type="password" required minlength="8" autocomplete="new-password" />
        </label>
        <label class="auth-field">Nhập lại mật khẩu
          <input v-model="form.password_confirmation" type="password" required autocomplete="new-password" />
        </label>
      </div>
      <button class="aydn6q_googleBtn auth-submit" :disabled="loading">{{ loading ? 'Đang tạo…' : 'Tạo tài khoản' }} <TmIcon :d="I.arrowRight" /></button>
    </form>

    <template #footer>
      <p>Đã có tài khoản? <RouterLink to="/login">Đăng nhập</RouterLink></p>
    </template>
  </AuthShell>
</template>
