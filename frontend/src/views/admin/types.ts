export interface AttemptRow {
  id: number; test: string; section: string | null; correct: number | null; total: number
  score: number | null; submitted_at: string; user?: { id: number; name: string }
}

export interface AdminUser {
  id: number; name: string; email: string; role: string; created_at: string
  target_score: number | null; locked_at: string | null; attempts_count?: number
}

export const formatDate = (iso: string) => new Date(iso).toLocaleDateString('vi-VN')
