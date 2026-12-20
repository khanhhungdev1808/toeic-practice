<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { errorMessage } from '@/api/client'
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
    router.push('/de-thi')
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
      <h1 class="text-2xl font-bold">Tạo tài khoản</h1>
      <p v-if="error" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ error }}</p>
      <div>
        <label class="label" for="name">Họ tên</label>
        <input id="name" v-model="form.name" class="input" required autocomplete="name" />
      </div>
      <div>
        <label class="label" for="email">Email</label>
        <input id="email" v-model="form.email" class="input" type="email" required autocomplete="email" />
      </div>
      <div>
        <label class="label" for="password">Mật khẩu (ít nhất 8 ký tự)</label>
        <input id="password" v-model="form.password" class="input" type="password" required minlength="8" autocomplete="new-password" />
      </div>
      <div>
        <label class="label" for="password2">Nhập lại mật khẩu</label>
        <input id="password2" v-model="form.password_confirmation" class="input" type="password" required autocomplete="new-password" />
      </div>
      <button class="btn-primary w-full" :disabled="loading">{{ loading ? 'Đang tạo…' : 'Đăng ký' }}</button>
      <p class="text-center text-sm text-muted">Đã có tài khoản? <RouterLink to="/login" class="font-semibold text-brand-700">Đăng nhập</RouterLink></p>
    </form>
  </div>
</template>
