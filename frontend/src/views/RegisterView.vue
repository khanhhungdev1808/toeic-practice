<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { errorMessage } from '@/api/client'
import AuthShell from '@/components/AuthShell.vue'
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
  <AuthShell eyebrow="Đăng ký" title="Lấy vé lên đường" subtitle="Tạo tài khoản miễn phí trong 30 giây để bắt đầu hành trình TOEIC.">
    <form class="space-y-4" @submit.prevent="submit">
      <p v-if="error" class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ error }}</p>
      <div>
        <label class="label" for="name">Họ tên</label>
        <input id="name" v-model="form.name" class="input" required autocomplete="name" />
      </div>
      <div>
        <label class="label" for="email">Email</label>
        <input id="email" v-model="form.email" class="input" type="email" required autocomplete="email" placeholder="ban@example.com" />
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="label" for="password">Mật khẩu (≥ 8 ký tự)</label>
          <input id="password" v-model="form.password" class="input" type="password" required minlength="8" autocomplete="new-password" />
        </div>
        <div>
          <label class="label" for="password2">Nhập lại mật khẩu</label>
          <input id="password2" v-model="form.password_confirmation" class="input" type="password" required autocomplete="new-password" />
        </div>
      </div>
      <button class="btn-primary w-full !py-3.5 text-base" :disabled="loading">{{ loading ? 'Đang tạo…' : 'Tạo tài khoản →' }}</button>
    </form>
    <p class="mt-5 text-center text-sm text-muted">Đã có tài khoản? <RouterLink to="/login" class="font-semibold text-brand-700 hover:underline">Đăng nhập</RouterLink></p>
  </AuthShell>
</template>
