// Kiểu dữ liệu trả về từ API Laravel (khớp với các Resource ở backend)

export interface User {
  id: number
  name: string
  email: string
  role: 'user' | 'admin'
  target_score: number | null
  daily_minutes: number
  exam_date: string | null
}

export interface Choice {
  label: string
  text: string | null
}

/** Nhóm câu dùng chung đoạn hội thoại / đoạn văn (Part 3, 4, 6, 7) */
export interface QuestionGroup {
  id: number
  part: number
  passage?: string
  audio_url?: string
  image_url?: string
  transcript?: string // chỉ có khi xem lại bài
  translation?: string
}

export interface Question {
  id: number
  code: string | null
  part: number
  category: string | null
  level: number | null
  passage: string | null
  audio_url: string | null
  image_url: string | null
  stem: string | null
  choices: Choice[]
  group?: QuestionGroup | null
}

/** Câu hỏi kèm đáp án và lời giải */
export interface QuestionDetail extends Question {
  answer: string
  transcript: string | null
  translation: string | null
  explanation: string | null
  tip: string | null
  vocabulary: string | null
  selected?: string | null // lựa chọn của người làm (khi xem lại bài)
}

export interface Test {
  id: number
  slug: string
  title: string
  description: string | null
  duration_minutes: number
  is_published: boolean
  questions_count?: number
  parts?: Record<string, number>
  best_score?: number | null
  attempts_count?: number
  in_progress?: boolean
}

export interface Attempt {
  id: number
  test?: Test
  started_at: string
  deadline_at: string
  submitted_at: string | null
  total_questions: number
  correct_count: number | null
  listening_correct: number | null
  reading_correct: number | null
  listening_score: number | null
  reading_score: number | null
  total_score: number | null
}

export interface Topic {
  id: number
  slug: string
  name: string
  name_en: string | null
  words_count?: number
  known_count?: number
}

export type WordStatus = 'learning' | 'known' | null

export interface Word {
  id: number
  word: string
  ipa: string | null
  pos: string | null
  meaning: string
  band: number | null
  example: string | null
  status?: WordStatus
  box?: number | null // hộp Leitner 1-5 (null: chưa học)
  next_review_at?: string | null
  topic?: { slug: string; name: string }
}

export interface Stats {
  activity_days: string[]
  streak: number
  today: { words_reviewed: number; attempts: number }
  words_total: number
  best_score: number | null
  latest_score: number | null
  attempts: number
  questions_answered: number
  accuracy: number | null
  words_known: number
  words_learning: number
  by_category: { part: number; category: string; total: number; correct: number; accuracy: number }[]
  recent: { id: number; test: string; submitted_at: string; accuracy: number; reading_score: number | null; listening_score: number | null }[]
}

/** Dạng phân trang của Laravel */
export interface Paginated<T> {
  data: T[]
  meta: { current_page: number; last_page: number; total: number; per_page: number }
}

/** Câu đã làm sai (Sổ tay) */
export interface Mistake extends QuestionDetail {
  test: string
  answered_at: string
}
