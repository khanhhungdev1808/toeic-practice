import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { resetBookmarks } from '@/lib/bookmarks'
import { api, TOKEN_KEY } from '@/api/client'
import type { User } from '@/api/types'

/** Trạng thái đăng nhập dùng chung toàn app */
export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const token = ref<string | null>(localStorage.getItem(TOKEN_KEY))
  const ready = ref(false) // đã kiểm tra token lúc mở app chưa

  const isLoggedIn = computed(() => !!user.value)
  const isAdmin = computed(() => user.value?.role === 'admin')

  function setSession(data: { user: User; token: string }) {
    user.value = data.user
    token.value = data.token
    localStorage.setItem(TOKEN_KEY, data.token)
  }

  async function login(email: string, password: string) {
    const { data } = await api.post('/login', { email, password })
    setSession(data)
  }

  async function register(payload: { name: string; email: string; password: string; password_confirmation: string }) {
    const { data } = await api.post('/register', payload)
    setSession(data)
  }

  /** Gọi 1 lần khi mở app: nếu có token thì lấy thông tin người dùng */
  async function fetchMe() {
    if (token.value) {
      try {
        const { data } = await api.get('/me')
        user.value = data.data
      } catch {
        clear()
      }
    }
    ready.value = true
  }

  async function logout() {
    try {
      await api.post('/logout')
    } finally {
      clear()
    }
  }

  /** Sửa hồ sơ / mục tiêu học (PUT /api/me) */
  async function updateProfile(payload: Partial<Pick<User, 'name' | 'target_score' | 'daily_minutes' | 'exam_date'>>) {
    const { data } = await api.put('/me', payload)
    user.value = data.data
  }

  function clear() {
    resetBookmarks() // danh sách câu đánh dấu thuộc về tài khoản vừa thoát
    user.value = null
    token.value = null
    localStorage.removeItem(TOKEN_KEY)
  }

  return { user, token, ready, isLoggedIn, isAdmin, login, register, fetchMe, logout, updateProfile }
})
