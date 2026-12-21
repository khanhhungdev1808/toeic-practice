import type { QuestionDetail, Stats } from '@/api/types'

/**
 * Trạng thái một "chuyên đề" (dạng câu) dựa trên thống kê /me/stats, theo 4 mức của giao diện gốc:
 * new = chưa làm, learning = đang làm quen, passed = đúng ≥ 80%, weak = đã làm ≥ 3 câu mà đúng < 50%.
 */
export type TopicStatus = 'new' | 'learning' | 'passed' | 'weak'
export const STATUS_LABEL: Record<TopicStatus, string> = { new: 'Chưa làm', learning: 'Đang làm quen', passed: 'Đạt mốc', weak: 'Cần củng cố' }

export function topicStat(stats: Stats | null, part: number, category: string | null) {
  return stats?.by_category.find((c) => c.part === part && c.category === category) ?? null
}

export function topicStatus(stats: Stats | null, part: number, category: string | null): TopicStatus {
  const s = topicStat(stats, part, category)
  if (!s || !s.total) return 'new'
  if (s.accuracy >= 80) return 'passed'
  return s.accuracy < 50 && s.total >= 3 ? 'weak' : 'learning'
}

/** Số câu mỗi lượt: Part lẻ câu tính theo câu, Part theo nhóm tính theo số đoạn */
export const isGroupPart = (part: number) => [3, 4, 6, 7].includes(part)

/** Kết quả chấm 1 câu trong màn luyện. selected = null: hết giờ hoặc bỏ qua (mở lời thoại trước khi chọn) */
export type RunResult = { selected: string | null; correct: boolean; detail: QuestionDetail }
