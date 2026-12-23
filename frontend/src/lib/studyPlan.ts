import { api } from '@/api/client'

export type PlanTask = {
  key: string
  type: 'vocab' | 'practice' | 'notebook' | 'exam'
  title: string
  desc: string
  minutes: number
  link: string
  part: number | null
  category: string | null
  done: boolean
}
export type PlanDay = { n: number; date: string; phase: 1 | 2 | 3; rest: boolean; tasks: PlanTask[] }
export type PlanSettings = {
  start_date: string
  current_score: number | null
  target_score: number
  daily_minutes: number
  exam_date: string | null
  days_per_week: 5 | 6 | 7
  priority_parts: number[]
}
export type StudyPlan = {
  settings: PlanSettings
  days: PlanDay[]
  phases: Record<string, string>
  review_due: number
  start_estimate: { score: number; source: 'input' | 'predicted' | 'guess' }
}

export const fetchPlan = async (): Promise<StudyPlan> => (await api.get('/me/study-plan')).data.data
export const savePlan = async (s: Omit<PlanSettings, 'start_date'>): Promise<StudyPlan> => (await api.put('/me/study-plan', s)).data.data
export const resetPlan = async (): Promise<StudyPlan> => (await api.post('/me/study-plan/reset')).data.data

/**
 * Quỹ thời gian có đủ cho mức tăng điểm không (cách ước lượng của trang gốc):
 * mỗi điểm tăng cần khoảng 1,2–1,8 giờ học, điểm càng cao càng tốn hơn.
 */
export function feasibility(current: number, target: number, studyDays: number, minutes: number) {
  const gain = Math.max(0, target - current)
  const planned = Math.max(0.5, (Math.max(1, studyDays) * Math.max(10, minutes)) / 60)
  const needed = Math.round(gain * (current < 400 ? 1.2 : current < 650 ? 1.4 : 1.8))
  if (gain <= 0 || needed <= planned) return null
  return needed / planned < 2.2
    ? { level: 'tight' as const, text: `Quỹ thời gian khá sát cho mức tăng +${gain} điểm (${minutes} phút/ngày trong ${studyDays} ngày). Thêm phút mỗi ngày hoặc thêm 1 đề thi thử cuối tuần sẽ về đích chắc hơn.` }
    : { level: 'unrealistic' as const, text: `Mục tiêu tăng +${gain} điểm (${current} → ${target}) trong ${studyDays} ngày với ${minutes} phút/ngày vượt xa quỹ thời gian thực tế. Nên đặt mốc trung gian trước hoặc tăng thời lượng học.` }
}

/** "2026-12-21" -> "21/12" */
export const dayMonth = (d: string) => `${d.slice(8, 10)}/${d.slice(5, 7)}`
export const weekdayName = (d: string) => ['CN', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'][new Date(`${d}T00:00:00`).getDay()]!
