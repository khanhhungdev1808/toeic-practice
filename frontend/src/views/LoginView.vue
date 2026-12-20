<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { errorMessage } from '@/api/client'
import AuthShell from '@/components/AuthShell.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const form = reactive({ email: '', password: '' })
const error = ref('')
const loading = ref(false)

// Tài khoản do `php artisan db:seed` tạo, chỉ dùng khi chạy trên máy
const demoAccounts = [
  { label: 'Học viên mẫu', email: 'student@example.com' },
  { label: 'Quản trị mẫu', email: 'admin@example.com' },
]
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
  <AuthShell eyebrow="Đăng nhập" title="Sẵn sàng vào học?" subtitle="Đăng nhập để làm đề, lưu tiến độ và ôn lại câu sai.">
    <form class="space-y-4" @submit.prevent="submit">
      <p v-if="error" class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ error }}</p>
      <div>
        <label class="label" for="email">Email</label>
        <input id="email" v-model="form.email" class="input" type="email" required autocomplete="email" placeholder="ban@example.com" />
      </div>
      <div>
        <label class="label" for="password">Mật khẩu</label>
        <input id="password" v-model="form.password" class="input" type="password" required autocomplete="current-password" />
      </div>
      <button class="btn-primary w-full !py-3.5 text-base" :disabled="loading">{{ loading ? 'Đang đăng nhập…' : 'Đăng nhập →' }}</button>
    </form>

    <div class="my-5 flex items-center gap-3 text-sm text-muted"><span class="h-px flex-1 bg-line" />hoặc dùng tài khoản mẫu<span class="h-px flex-1 bg-line" /></div>
    <div class="grid grid-cols-2 gap-3">
      <button v-for="a in demoAccounts" :key="a.email" type="button" class="btn-outline !rounded-full text-sm" @click="useDemo(a.email)">{{ a.label }}</button>
    </div>
    <p class="mt-5 text-center text-sm text-muted">Chưa có tài khoản? <RouterLink to="/register" class="font-semibold text-brand-700 hover:underline">Đăng ký miễn phí</RouterLink></p>
  </AuthShell>
</template>
