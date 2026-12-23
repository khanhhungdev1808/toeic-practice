import { onUnmounted, ref } from 'vue'

/** File admin vừa chọn kèm URL tạm để xem trước khi upload */
export function useFilePreview() {
  const file = ref<File | null>(null)
  const url = ref<string | null>(null)
  const revoke = () => url.value && URL.revokeObjectURL(url.value)
  function pick(e: Event) {
    revoke()
    file.value = (e.target as HTMLInputElement).files?.[0] ?? null
    url.value = file.value ? URL.createObjectURL(file.value) : null
  }
  onUnmounted(revoke)
  return { file, url, pick }
}
