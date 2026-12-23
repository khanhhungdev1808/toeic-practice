import type { Stats } from '@/api/types'
import { catLabel } from '@/lib/categories'
import { statusFor, topicStat, type TopicStatus } from '@/lib/practice'

export const TOPIC_GROUPS = [
  { title: 'Part 1 · Mô tả tranh', parts: [1] },
  { title: 'Part 2 · Hỏi – đáp', parts: [2] },
  { title: 'Part 3–4 · Hội thoại & bài nói', parts: [3, 4] },
  { title: 'Part 5–6 · Ngữ pháp & từ vựng', parts: [5, 6] },
  { title: 'Part 7 · Đọc hiểu', parts: [7] },
]

export type Topic = {
  group: string
  label: string
  /** Part và dạng câu có nhiều câu nhất trong chủ đề, dùng cho nút "Luyện" */
  part: number
  category: string
  total: number
  correct: number
  accuracy: number
  status: TopicStatus
}

/**
 * Gộp các dạng câu cùng nghĩa thành một chủ đề: dữ liệu nhập từ nhiều nguồn nên có cả "Word Form" lẫn "Từ loại",
 * và một chủ đề ngữ pháp xuất hiện ở cả Part 5 và Part 6.
 */
export function mergeTopics(cats: { part: number; category: string | null; total: number }[], stats: Stats | null): Topic[] {
  const out = new Map<string, Topic & { size: number }>()
  for (const c of cats) {
    const group = TOPIC_GROUPS.find((g) => g.parts.includes(c.part))
    if (!group || !c.category) continue
    const label = catLabel(c.category)
    const key = `${group.title}|${label.toLowerCase()}`
    const t = out.get(key) ?? { group: group.title, label, part: c.part, category: c.category, size: 0, total: 0, correct: 0, accuracy: 0, status: 'new' as TopicStatus }
    const s = topicStat(stats, c.part, c.category)
    t.total += s?.total ?? 0
    t.correct += s?.correct ?? 0
    if (c.total > t.size) Object.assign(t, { size: c.total, part: c.part, category: c.category })
    out.set(key, t)
  }
  return [...out.values()].map((t) => {
    const accuracy = t.total ? Math.round((100 * t.correct) / t.total) : 0
    return { ...t, accuracy, status: statusFor(t.part, t.total, accuracy) }
  })
}
