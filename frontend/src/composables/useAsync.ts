import { ref } from 'vue'
import { errorMessage } from '@/api/client'

/** Gói một hàm async: tự quản lý trạng thái loading và lỗi */
export function useAsync<T>(fn: () => Promise<T>) {
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function run(): Promise<T | undefined> {
    loading.value = true
    error.value = null
    try {
      return await fn()
    } catch (e) {
      error.value = errorMessage(e)
    } finally {
      loading.value = false
    }
  }

  return { loading, error, run }
}
