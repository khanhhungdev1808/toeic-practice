import type { AttemptSection, Test } from '@/api/types'

/** Nguồn đề suy ra từ slug: tm-... (đề full), ets-... (ETS), còn lại là đề luyện tự soạn */
export const SOURCES = [
  { key: 'tm', label: 'Đề full 200 câu', tagline: 'Đề đủ 200 câu, 7 Part, chấm thang 990 như thi thật', test: (s: string) => s.startsWith('tm-') },
  { key: 'ets', label: 'ETS mẫu', tagline: 'Đề mẫu miễn phí của ETS, làm để quen cấu trúc đề', test: (s: string) => s.startsWith('ets') },
  { key: 'own', label: 'Đề luyện theo Part', tagline: 'Đề ngắn 15–20 phút, luyện riêng một Part', test: (s: string) => !s.startsWith('tm-') && !s.startsWith('ets') },
]
export const sourceOf = (t: Test) => SOURCES.find((s) => s.test(t.slug))!

/** Đề nên làm tiếp: đang làm dở, nếu không thì đề chưa làm đầu tiên */
export const nextOf = (list: Test[]) => list.find((t) => t.in_progress) ?? list.find((t) => !t.attempts_count) ?? list[0]

/** Các kiểu thi rút từ một đề (khớp SectionService ở backend) */
export const SECTIONS: Record<Exclude<AttemptSection, 'full'>, { title: string; minutes: number; questions: string; parts: (p: number) => boolean }> = {
  lc: { title: 'Thi thử Listening', minutes: 45, questions: '100 câu', parts: (p) => p <= 4 },
  rc: { title: 'Thi thử Reading', minutes: 75, questions: '100 câu', parts: (p) => p >= 5 },
  mini: { title: 'Mini test', minutes: 20, questions: '25 câu', parts: () => true },
}
export const SECTION_MINI_COUNT: Record<number, number> = { 1: 2, 2: 4, 3: 3, 4: 3, 5: 5, 6: 4, 7: 4 }
export const sectionLabel = (s?: AttemptSection) => (s && s !== 'full' ? SECTIONS[s].title : '')
