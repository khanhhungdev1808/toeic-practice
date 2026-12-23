import { api } from '@/api/client'
import type { Word } from '@/api/types'
import { useAuthStore } from '@/stores/auth'

/** Đọc từ bằng giọng đọc có sẵn của trình duyệt (Web Speech API, không cần mạng) */
export function speak(text: string, lang: 'en-US' | 'en-GB' = 'en-US') {
  if (!('speechSynthesis' in window)) return
  const u = new SpeechSynthesisUtterance(text)
  u.lang = lang
  u.rate = 0.9
  speechSynthesis.cancel()
  speechSynthesis.speak(u)
}

/** Lưu trạng thái học của một từ (chỉ khi đã đăng nhập). Cập nhật giao diện ngay, không chờ API. */
export async function saveWordStatus(word: Word, status: 'learning' | 'known') {
  word.status = status
  if (useAuthStore().isLoggedIn) await api.put(`/words/${word.id}/progress`, { status }).catch(() => {})
}

/**
 * Ghi nhận một lần ôn theo lịch Leitner: nhớ thì lên 1 hộp, quên thì về hộp 1 (backend tính hạn ôn kế tiếp).
 * Giao diện cập nhật ngay bằng kết quả API trả về.
 */
export async function reviewWord(word: Word, remembered: boolean) {
  if (!remembered) word.status = 'learning'
  if (!useAuthStore().isLoggedIn) return
  try {
    const { data } = await api.post(`/words/${word.id}/review`, { remembered })
    word.status = data.status
    word.box = data.box
    word.next_review_at = data.next_review_at
  } catch { /* lỗi mạng: lần ôn sau sẽ ghi lại */ }
}

/** Trộn mảng (Fisher–Yates) */
export function shuffle<T>(arr: T[]): T[] {
  const a = [...arr]
  for (let i = a.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1))
    ;[a[i], a[j]] = [a[j]!, a[i]!]
  }
  return a
}

/** Kỷ lục lưu trên máy (Nước rút, Bắn từ) */
export const getRecord = (key: string) => Number(localStorage.getItem(`record_${key}`) ?? 0)
export function saveRecord(key: string, score: number) {
  if (score > getRecord(key)) localStorage.setItem(`record_${key}`, String(score))
}
