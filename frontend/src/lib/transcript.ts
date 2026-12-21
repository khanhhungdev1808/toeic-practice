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
  kind: 'prompt' | 'option'
  /** A–D với dòng đáp án */
  label?: string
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

/**
 * Đọc to một câu bằng giọng đọc có sẵn của trình duyệt (Web Speech API, miễn phí, chạy offline).
 * Bản gốc phát lại đúng đoạn trong file audio; dữ liệu của mình không có mốc thời gian từng câu nên dùng cách này.
 */
export function speak(text: string) {
  if (!('speechSynthesis' in window)) return
  window.speechSynthesis.cancel()
  const u = new SpeechSynthesisUtterance(text)
  u.lang = 'en-US'
  u.rate = 0.95
  window.speechSynthesis.speak(u)
}
