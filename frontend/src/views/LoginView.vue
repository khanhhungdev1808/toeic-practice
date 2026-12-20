<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { errorMessage } from '@/api/client'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const form = reactive({ email: '', password: '' })
const error = ref('')
const loading = ref(false)

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await auth.login(form.email, form.password)
    router.push((route.query.redirect as string) || '/de-thi')
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="container-page grid place-items-center py-16">
    <form class="card w-full max-w-md space-y-4 p-8" @submit.prevent="submit">
      <h1 class="text-2xl font-bold">Đăng nhập</h1>
      <p v-if="error" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ error }}</p>
      <div>
        <label class="label" for="email">Email</label>
        <input id="email" v-model="form.email" class="input" type="email" required autocomplete="email" />
      </div>
      <div>
        <label class="label" for="password">Mật khẩu</label>
        <input id="password" v-model="form.password" class="input" type="password" required autocomplete="current-password" />
      </div>
      <button class="btn-primary w-full" :disabled="loading">{{ loading ? 'Đang đăng nhập…' : 'Đăng nhập' }}</button>
      <p class="text-center text-sm text-muted">Chưa có tài khoản? <RouterLink to="/register" class="font-semibold text-brand-700">Đăng ký</RouterLink></p>
      <p class="rounded-lg bg-cream p-3 text-xs text-muted">Tài khoản mẫu: <b>student@example.com</b> / <b>password</b> (admin: admin@example.com)</p>
    </form>
  </div>
</template>
