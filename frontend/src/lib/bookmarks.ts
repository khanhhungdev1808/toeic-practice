import { ref } from 'vue'
import { api } from '@/api/client'

/**
 * Câu đã đánh dấu "ôn lại sau" (nằm trong Sổ tay). Dùng chung một danh sách cho mọi màn luyện,
 * tải một lần khi cần. Chỉ dành cho người đã đăng nhập vì Sổ tay lưu trên server.
 */
const ids = ref<Set<number>>(new Set())
let loaded: Promise<void> | null = null

export function loadBookmarks() {
  loaded ??= api
    .get<{ data: number[] }>('/me/bookmarks')
    .then((r) => void (ids.value = new Set(r.data.data)))
    .catch(() => void (loaded = null))
  return loaded
}

export const isBookmarked = (id: number) => ids.value.has(id)

/** Đổi ngay trên giao diện rồi mới gửi lên server; lỗi thì trả lại như cũ */
export async function toggleBookmark(id: number) {
  const on = !ids.value.has(id)
  const set = (v: boolean) => {
    const next = new Set(ids.value)
    if (v) next.add(id)
    else next.delete(id)
    ids.value = next
  }
  set(on)
  try {
    await api.put(`/me/bookmarks/${id}`, { saved: on })
  } catch {
    set(!on)
  }
}

/** Đăng xuất thì xoá danh sách của người trước */
export function resetBookmarks() {
  ids.value = new Set()
  loaded = null
}
