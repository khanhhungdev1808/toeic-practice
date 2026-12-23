import type { QuestionDetail, Stats } from '@/api/types'
import { useAuthStore } from '@/stores/auth'

/**
 * Trạng thái một "chuyên đề" (dạng câu) dựa trên thống kê /me/stats, theo 4 mức của giao diện gốc:
 * new = chưa làm, learning = làm chưa đủ 10 câu, passed = đạt mốc, weak = đủ 10 câu mà chưa đạt.
 * Mốc đạt phụ thuộc điểm mục tiêu của người học (cách tính của trang gốc), xem passMark().
 */
export type TopicStatus = 'new' | 'learning' | 'passed' | 'weak'
export const STATUS_LABEL: Record<TopicStatus, string> = { new: 'Chưa làm', learning: 'Đang làm quen', passed: 'Đạt mốc', weak: 'Cần củng cố' }

/** Chỉnh mốc theo độ khó của từng Part: Part 1, 2 dễ nên đòi cao hơn, Part 7 khó nên thấp hơn */
const PART_OFFSET: Record<number, number> = { 1: 6, 2: 3, 3: -2, 4: -2, 5: 2, 6: 2, 7: -4 }
const MIN_ANSWERS = 10

/** Mốc đạt (%) = mục tiêu / 990, giữ trong 60–90, rồi cộng chênh lệch theo Part. Chưa chọn mục tiêu thì lấy 650. */
export function passMark(part?: number): number {
  const target = useAuthStore().user?.target_score ?? 650
  const base = Math.min(90, Math.max(60, (target / 990) * 100))
  return part ? Math.round(Math.min(92, Math.max(55, base + (PART_OFFSET[part] ?? 0)))) : Math.round(base)
}

export function topicStat(stats: Stats | null, part: number, category: string | null) {
  return stats?.by_category.find((c) => c.part === part && c.category === category) ?? null
}

export function topicStatus(stats: Stats | null, part: number, category: string | null): TopicStatus {
  const s = topicStat(stats, part, category)
  return statusFor(part, s?.total ?? 0, s?.accuracy ?? 0)
}

export function statusFor(part: number, total: number, accuracy: number): TopicStatus {
  if (!total) return 'new'
  if (total < MIN_ANSWERS) return 'learning'
  return accuracy >= passMark(part) ? 'passed' : 'weak'
}

/** Số câu mỗi lượt: Part lẻ câu tính theo câu, Part theo nhóm tính theo số đoạn */
export const isGroupPart = (part: number) => [3, 4, 6, 7].includes(part)

/** Kết quả chấm 1 câu trong màn luyện. selected = null: hết giờ hoặc bỏ qua (mở lời thoại trước khi chọn) */
export type RunResult = { selected: string | null; correct: boolean; detail: QuestionDetail }
