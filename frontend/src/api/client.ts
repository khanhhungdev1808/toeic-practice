import axios, { AxiosError } from 'axios'

export const TOKEN_KEY = 'toeic_token'

/** Một instance axios dùng chung cho cả app */
export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api',
  headers: { Accept: 'application/json' },
})

// Gắn token vào mọi request (nếu đã đăng nhập)
api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

// Token hết hạn / bị thu hồi -> xóa token và về trang đăng nhập
api.interceptors.response.use(
  (res) => res,
  (error: AxiosError) => {
    if (error.response?.status === 401 && localStorage.getItem(TOKEN_KEY)) {
      localStorage.removeItem(TOKEN_KEY)
      const back = encodeURIComponent(location.pathname)
      location.href = `/login?redirect=${back}`
    }
    return Promise.reject(error)
  },
)

/** Lấy thông báo lỗi dễ đọc từ response Laravel (lỗi validate 422 hoặc message) */
export function errorMessage(error: unknown): string {
  if (error instanceof AxiosError) {
    const data = error.response?.data as { message?: string; errors?: Record<string, string[]> } | undefined
    const first = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined
    if (first) return first
    if (data?.message) return data.message
    if (!error.response) return 'Không kết nối được tới máy chủ. Backend đã chạy chưa?'
  }
  return 'Đã có lỗi xảy ra.'
}
