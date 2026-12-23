<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { errorMessage } from '@/api/client'
import AuthShell from '@/components/AuthShell.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const form = reactive({ email: '', password: '' })
const error = ref('')
const loading = ref(false)

// Nút điền nhanh tài khoản do `php artisan db:seed` tạo, chỉ dùng khi chạy trên máy
// Bản build production không có các tài khoản này nên ẩn nút
const demoAccounts = import.meta.env.DEV
  ? [
      { label: 'Học viên mẫu', email: 'student@example.com' },
      { label: 'Quản trị mẫu', email: 'admin@example.com' },
    ]
  : []
function useDemo(email: string) {
  form.email = email
  form.password = 'password'
}

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await auth.login(form.email, form.password)
    router.push((route.query.redirect as string) || '/hom-nay')
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthShell eyebrow="Đăng nhập / Đăng ký" title="Sẵn sàng vào học?" subtitle="Đăng nhập để làm đề, lưu tiến độ và ôn lại câu sai.">
    <form @submit.prevent="submit">
      <p v-if="error" class="aydn6q_errorBox">{{ error }}</p>
      <label class="auth-field">Email
        <input v-model="form.email" type="email" required autocomplete="email" placeholder="ban@example.com" />
      </label>
      <label class="auth-field">Mật khẩu
        <input v-model="form.password" type="password" required autocomplete="current-password" />
      </label>
      <button class="aydn6q_googleBtn auth-submit" :disabled="loading">{{ loading ? 'Đang đăng nhập…' : 'Đăng nhập' }} <TmIcon :d="I.arrowRight" /></button>
    </form>

    <div class="aydn6q_orDivider"><span>hoặc</span></div>
    <RouterLink to="/hom-nay" class="aydn6q_guestBtn" style="text-decoration: none"><TmIcon :d="I.user" :size="18" />Vào học ngay, không cần tài khoản</RouterLink>
    <p class="aydn6q_guestHint">Không đăng nhập vẫn xem bài học và luyện tập được, nhưng kết quả không được lưu.</p>
    <div v-if="demoAccounts.length" class="auth-demo" style="margin-top: 12px">
      <button v-for="a in demoAccounts" :key="a.email" type="button" class="aydn6q_inAppSecondary" @click="useDemo(a.email)">{{ a.label }}</button>
    </div>

    <template #footer>
      <p>Chưa có tài khoản? <RouterLink to="/register">Đăng ký miễn phí</RouterLink></p>
    </template>
  </AuthShell>
</template>
