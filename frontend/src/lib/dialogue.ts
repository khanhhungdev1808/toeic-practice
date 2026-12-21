import { api } from '@/api/client'
import { splitSentences, type TranscriptLine } from '@/lib/transcript'

/**
 * Lấy chữ lời thoại cho các tab luyện nghe (Chép chính tả, Đọc nhại, Xem lời thoại).
 * API chỉ trả chữ từng dòng, không có đáp án, nên gọi được cả khi chưa chọn đáp án.
 *   question: Part 1, 2 (câu hỏi + các lựa chọn) · group: Part 3, 4 (từng lượt nói)
 * Lưu lại theo khoá để chuyển qua lại giữa các tab không phải tải lại.
 */
export type LineSource = 'question' | 'group'

const cache = new Map<string, Promise<TranscriptLine[]>>()

export function loadLines(source: LineSource, id: number): Promise<TranscriptLine[]> {
  const key = `${source}:${id}`
  if (!cache.has(key)) {
    const url = source === 'group' ? `/practice/dictation/group/${id}` : `/practice/dictation/${id}`
    const p = api.get<{ data: { lines: TranscriptLine[] } }>(url).then((r) => r.data.data.lines)
    p.catch(() => cache.delete(key)) // lỗi mạng thì lần sau được thử lại
    cache.set(key, p)
  }
  return cache.get(key)!
}

/** Bài nói Part 4 chỉ có một người: chia thành từng câu để luyện, thay vì một đoạn rất dài */
export function practiceLines(lines: TranscriptLine[]): TranscriptLine[] {
  const speakers = new Set(lines.map((l) => l.label ?? ''))
  if (lines.every((l) => l.kind === 'speaker') && speakers.size <= 1)
    return lines.flatMap((l) => splitSentences(l.text).map((text) => ({ ...l, text })))
  return lines
}
