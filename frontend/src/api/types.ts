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

export type AttemptSection = 'full' | 'lc' | 'rc' | 'mini'

export interface Attempt {
  id: number
  section?: AttemptSection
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
  today: { words_reviewed: number; attempts: number; practice_answers?: number }
  words_total: number
  best_score: number | null
  latest_score: number | null
  /** Điểm dự đoán do backend tính (PredictionService): từ đề full hợp lệ hoặc từ >= 50 câu đã làm */
  predicted: { score: number; listening: number; reading: number; source: 'full' | 'practice'; answered: number } | null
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
/** Trạng thái ôn của câu sai theo hộp Leitner (MistakeService::toArray) */
export interface MistakeReview {
  box: number
  wrong_count: number
  next_review_at: string | null
  mastered: boolean
  /** Người học tự bấm đánh dấu trên màn luyện */
  bookmarked?: boolean
  due: boolean
}

export interface Mistake extends QuestionDetail {
  test: string | null
  selected: string | null
  answered_at: string
  review: MistakeReview
}

/* ---------- Luyện viết ---------- */
export type WritingType = 'sentence' | 'email' | 'essay'

export interface WritingRules {
  label: string
  questions: string
  minutes: number
  max_score: number
  min_words: number
  target_words: number
}

/** Thẻ đề trong danh sách */
export interface WritingTaskSummary {
  slug: string
  type: WritingType
  title: string
  level: string | null
  focus: string | null
  preview: string | null
  thumbs: string[]
  /** Điểm AI gần nhất (chỉ có khi đã đăng nhập và đã chấm) */
  last: { score: number; max: number; at: string } | null
}

export interface WritingPhrase {
  en: string
  vi: string
}

/** Đề đầy đủ, KHÔNG có bài mẫu (bài mẫu chỉ trả về sau khi kiểm tra / nộp) */
export interface WritingTask {
  slug: string
  type: WritingType
  title: string
  level: string | null
  focus: string | null
  rules: WritingRules
  max_total: number
  content: {
    items?: { image_url: string | null; words: string[] }[]
    email?: { from: string; to: string; subject: string; body: string }
    directions?: string | null
    requirements?: string[]
    question?: string
    vietnamese?: string | null
    hints?: string[]
    phrases?: WritingPhrase[]
  }
}

export interface WritingSample {
  items?: { tip: string | null; models: string[] }[]
  model?: string | null
}

export interface WritingChecks {
  type: WritingType
  word_count: number
  items?: { words: number; used: string[]; missing: string[]; one_sentence: boolean; ok: boolean }[]
  min_words?: number
  target_words?: number
  enough?: boolean
  reached_target?: boolean
}

export interface WritingFeedback {
  score: number
  max: number
  level: string
  summary: string
  items: { index: number; score: number; corrected: string; comment: string }[]
  fixes: { before: string; after: string; note: string }[]
  tip: string
}

export interface WritingSubmission {
  id: number
  task?: { slug: string; type: WritingType; title: string }
  answers: string[]
  word_count: number
  checks: WritingChecks
  duration_seconds: number | null
  ai_score: number | null
  ai_max: number | null
  ai_feedback: WritingFeedback | null
  graded_at: string | null
  created_at: string
}

/** Câu dịch Việt → Anh (không kèm câu mẫu cho tới khi kiểm tra) */
export interface WritingTranslation {
  slug: string
  level: 'A2' | 'B1' | 'B2'
  topic: string
  vi: string
  keywords: string[]
}

export interface TranslationCheck {
  keyword_hits: number
  keyword_total: number
  similarity: number
  model_en: string
  tip_vi: string | null
}

/** Điểm thi TOEIC thật người học tự nhập, kèm dự đoán đã chụp lúc nhập lần đầu */
export interface ActualScore {
  id: number
  exam_date: string
  total_score: number
  listening_score: number | null
  reading_score: number | null
  predicted_score: number | null
  difference: number | null
}

export interface PredictionAccuracy {
  sample: number
  min_sample: number
  mean_abs_error: number | null
}
