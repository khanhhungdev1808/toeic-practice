import type { WritingType } from '@/api/types'

/** Nhãn ngắn cho các nút chọn dạng bài (giống JWTDEa_segments của trang gốc) */
export type WritingFilter = 'all' | WritingType | 'translate'

export const WRITING_SEGMENTS: { key: WritingFilter; full: string; short: string }[] = [
  { key: 'all', full: 'Tất cả', short: 'Tất cả' },
  { key: 'sentence', full: 'Viết tranh (1–5)', short: 'Tranh' },
  { key: 'email', full: 'Trả lời email (6–7)', short: 'Email' },
  { key: 'essay', full: 'Bài luận (8)', short: 'Luận' },
  { key: 'translate', full: 'Dịch câu cơ bản', short: 'Dịch' },
]

/** Hướng dẫn từng dạng, hiện ở đầu nhóm và trong trang làm bài */
export const WRITING_INTRO: Record<WritingType, string> = {
  sentence: 'Mỗi tranh viết MỘT câu dùng cả hai từ cho sẵn. Được đổi dạng từ (thêm -s, -ed, -ing) và đổi thứ tự. 8 phút cho 5 câu.',
  email: 'Đọc email rồi viết thư trả lời, làm đủ từng yêu cầu của đề (ví dụ: hỏi 2 câu, đưa 1 đề nghị). 10 phút mỗi email.',
  essay: 'Nêu rõ quan điểm và bảo vệ bằng lý do, ví dụ cụ thể. Nên viết ít nhất 300 từ trong 30 phút.',
}

export const WRITING_SCALE: Record<WritingType, string> = {
  sentence: 'Thang điểm 0–3 mỗi câu',
  email: 'Thang điểm 0–4',
  essay: 'Thang điểm 0–5',
}

/** Đếm từ giống backend (WritingCheckService::countWords) để hiện số từ ngay khi gõ */
export function countWords(text: string): number {
  return text.match(/[\p{L}\p{N}][\p{L}\p{N}'’-]*/gu)?.length ?? 0
}

/** Bản nháp lưu trên máy, để tải lại trang hoặc đăng nhập xong vẫn còn bài đang viết */
const draftKey = (slug: string) => `writing-draft:${slug}`
export function loadDraft(slug: string): string[] | null {
  try {
    return JSON.parse(localStorage.getItem(draftKey(slug)) ?? 'null')
  } catch {
    return null
  }
}
export function saveDraft(slug: string, answers: string[]) {
  localStorage.setItem(draftKey(slug), JSON.stringify(answers))
}
export function clearDraft(slug: string) {
  localStorage.removeItem(draftKey(slug))
}
