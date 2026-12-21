/**
 * Tách lời thoại Part 1, 2 thành từng dòng để dựng khung "Lời thoại tương tác" (wx_VCW_*) giống bản gốc.
 *
 * Dữ liệu trong DB lưu lời thoại dạng văn bản, mỗi dòng một câu:
 *   Part 1: "(A) Customers are waiting...\n(B) ...\n(C) ...\n(D) ..."
 *   Part 2: "Question: Should we reserve...?\n(A) ...\n(B) ...\n(C) ..."
 * Bản dịch (translation) theo cùng thứ tự dòng, dòng câu hỏi có thể không có tiền tố.
 * Vì sao tách ở frontend: dữ liệu cũ đã nhập sẵn dạng văn bản, không cần đổi cấu trúc database.
 */
export type TranscriptLine = {
  /** speaker: một lượt nói của Part 3, 4 */
  kind: 'prompt' | 'option' | 'speaker'
  /** A–D với dòng đáp án; W/M (nữ/nam) với lượt nói Part 3, 4 */
  label?: string | null
  text: string
  /** Bản dịch tiếng Việt của dòng (nếu có) */
  vi?: string
}

const OPTION = /^\(([A-D])\)\s*(.*)$/
/** Tiền tố dòng câu hỏi/phát biểu của Part 2 */
const PROMPT = /^(?:question|statement|q|m|w|man|woman)\s*[:：]\s*/i

const lines = (s: string | null | undefined) => (s ?? '').split(/\r?\n/).map((l) => l.trim()).filter(Boolean)

export function parseTranscript(transcript: string | null | undefined, translation?: string | null): TranscriptLine[] {
  const src = lines(transcript)
  const vi = lines(translation)
  // Bản dịch tra theo nhãn (A)–(D); dòng không có nhãn (câu hỏi) tra theo thứ tự
  const viByLabel: Record<string, string> = {}
  const viPlain: string[] = []
  for (const l of vi) {
    const m = l.match(OPTION)
    if (m) viByLabel[m[1]!] = m[2]!
    else viPlain.push(l.replace(PROMPT, ''))
  }
  let plain = 0
  return src.map((l) => {
    const m = l.match(OPTION)
    if (m) return { kind: 'option', label: m[1], text: m[2]!, vi: viByLabel[m[1]!] }
    return { kind: 'prompt', text: l.replace(PROMPT, ''), vi: viPlain[plain++] }
  })
}

/** Chữ của từng đáp án (A → "Customers are waiting..."), dùng để hiện lên nút đáp án sau khi chấm */
export function optionTexts(transcript: string | null | undefined): Record<string, string> {
  const out: Record<string, string> = {}
  for (const l of parseTranscript(transcript)) if (l.kind === 'option' && l.label) out[l.label] = l.text
  return out
}

/** Tiền tố người nói Part 3, 4 (giống TranscriptService ở backend). N = người dẫn đọc đề, bỏ qua. */
const SPEAKER = /^(woman|man|narrator|[wmn])\s*\d?\s*[:：]\s*(.*)$/i
/** Câu dẫn đọc đề ("Questions 32 through 34 refer to..."), dữ liệu có khi không ghi tiền tố N: */
const INTRO = /^questions?\s+\d+\s*(?:through|to|and|-|–)\s*\d+\s+refers?\s+to\b/i
const SPEAKER_INLINE = /(?:^|\s)(?:woman|man|[wm])\s*\d?\s*[:：]\s*/gi

/**
 * Lời thoại Part 3, 4 theo lượt nói, kèm bản dịch. Bản dịch trong dữ liệu thường viết liền một đoạn
 * ("W: Chào... M: Tiếc là...") nên tách theo tiền tố W:/M: rồi ghép theo thứ tự với từng lượt nói.
 */
export function parseDialogue(transcript: string | null | undefined, translation?: string | null): TranscriptLine[] {
  const out: TranscriptLine[] = []
  for (const l of lines(transcript)) {
    const m = l.match(SPEAKER)
    const who = m ? m[1]![0]!.toUpperCase() : null
    const text = m ? m[2]! : l
    if (who === 'N' || INTRO.test(text)) continue
    out.push({ kind: 'speaker', label: who, text })
  }
  const vi = (translation ?? '').split(SPEAKER_INLINE).map((x) => x.trim()).filter(Boolean)
  // Chỉ ghép khi số đoạn dịch khớp số lượt nói, tránh gán nhầm bản dịch cho câu khác
  if (vi.length === out.length) out.forEach((l, i) => (l.vi = vi[i]))
  return out
}

/** Tên người nói hiển thị như bản gốc */
export function speakerName(l: { kind: string; label?: string | null }, part: number): string {
  if (l.kind === 'option') return `${part === 2 ? 'Đáp án' : 'Lựa chọn'} (${l.label})`
  if (l.kind === 'prompt') return part === 2 ? 'Câu hỏi / Phát biểu' : 'Lời thoại'
  return l.label === 'W' ? 'Người phụ nữ' : l.label === 'M' ? 'Người đàn ông' : 'Người nói'
}

/** Tách một đoạn thành từng câu (bài nói Part 4 thường là một đoạn dài của một người) */
export const splitSentences = (text: string) => text.split(/(?<=[.!?])\s+(?=["'A-Z0-9])/).map((x) => x.trim()).filter(Boolean)

/**
 * Đọc to một câu bằng giọng đọc có sẵn của trình duyệt (Web Speech API, miễn phí, chạy offline).
 * Bản gốc phát lại đúng đoạn trong file audio; dữ liệu của mình không có mốc thời gian từng câu nên dùng cách này.
 */
export function speak(text: string, opts: { rate?: number; onEnd?: () => void } = {}) {
  if (!('speechSynthesis' in window)) return opts.onEnd?.()
  window.speechSynthesis.cancel()
  const u = new SpeechSynthesisUtterance(text)
  u.lang = 'en-US'
  u.rate = opts.rate ?? 0.95
  if (opts.onEnd) {
    u.onend = opts.onEnd
    u.onerror = opts.onEnd
  }
  window.speechSynthesis.speak(u)
}
