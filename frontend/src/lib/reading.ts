/**
 * Tách đoạn văn Part 6, 7 thành cấu trúc để hiển thị giống bản gốc (_7lfKXa_*, bUxhVG_*).
 *
 * Dữ liệu trong DB chỉ là chữ thuần:
 * - Part 6 đánh dấu chỗ trống bằng `___(N)___` (N không thống nhất giữa các đề, nên đánh lại 1..k theo thứ tự).
 * - Part 7 nhiều đoạn (đoạn đôi, đoạn ba) ngăn bằng dòng `---`.
 * Vì vậy phần này tự đoán tiêu đề ("Questions 131-134 refer to..."), loại văn bản (E-mail, Notice...)
 * và các nhãn cần in đậm (To:, From:, "Tên [9:41 A.M.]") thay vì lưu thêm cột mới.
 */

/** Một mẩu trong dòng: chữ thường, chữ đậm, hoặc chỗ trống thứ `blank` (đếm từ 0) */
export interface Seg {
  kind: 'text' | 'bold' | 'blank'
  text?: string
  blank?: number
}
/** Một đoạn <p>: nhiều dòng, mỗi dòng nhiều mẩu */
export type Para = Seg[][]
export interface Passage {
  title: string | null
  type: string | null
  paras: Para[]
}

const BLANK = /_{2,}\s*\(\s*\d+\s*\)\s*_{2,}|_{3,}/g
const TITLE = /^questions?\s+\d+\s*(?:-|–|through|to|and)\s*\d+\s+refers?\s+to\b.*$/i
/** Nhãn đầu thư/email: in đậm phần "To:", phần sau giữ nguyên */
const HEADER = /^(To|From|Date|Subject|Sent|Re|Cc|Attachment|Attn)\s*:/i
/** Dòng người gửi trong chuỗi tin nhắn / chat: "Carla Mendes [9:41 A.M.]" */
const CHAT = /^[^\n[\]]{2,40}\s*\[\d{1,2}:\d{2}\s*[AP]\.?M\.?\]\s*$/i
/** Loại văn bản hay gặp ở Part 7; nếu dòng đầu chỉ là tên loại thì đưa lên huy hiệu */
const TYPES = [
  'e-mail', 'email', 'letter', 'article', 'notice', 'advertisement', 'memo', 'memorandum', 'schedule', 'form',
  'web page', 'webpage', 'text message chain', 'text-message chain', 'online chat discussion', 'review',
  'invoice', 'announcement', 'information', 'brochure', 'flyer', 'survey', 'report', 'receipt', 'agenda',
  'press release', 'job posting', 'notice board', 'coupon', 'ticket', 'itinerary', 'chart', 'table',
]

function lineSegs(line: string, counter: { n: number }): Seg[] {
  const out: Seg[] = []
  const head = line.match(HEADER)
  if (CHAT.test(line)) return [{ kind: 'bold', text: line.trim() }]
  let rest = line
  if (head) {
    out.push({ kind: 'bold', text: head[0] })
    rest = line.slice(head[0].length)
  }
  let last = 0
  for (const m of rest.matchAll(BLANK)) {
    if (m.index! > last) out.push({ kind: 'text', text: rest.slice(last, m.index) })
    out.push({ kind: 'blank', blank: counter.n++ })
    last = m.index! + m[0].length
  }
  if (last < rest.length) out.push({ kind: 'text', text: rest.slice(last) })
  return out
}

/** Tách một đoạn văn (đã bỏ dấu ---) thành tiêu đề, loại văn bản và các đoạn <p> */
function parseOne(raw: string, counter: { n: number }): Passage {
  const lines = raw.replace(/\r/g, '').split('\n')
  let title: string | null = null
  let type: string | null = null
  // Bỏ dòng trống ở đầu rồi xem dòng đầu có phải tiêu đề hay tên loại không
  while (lines.length && !lines[0]!.trim()) lines.shift()
  if (lines.length && TITLE.test(lines[0]!.trim())) title = lines.shift()!.trim()
  while (lines.length && !lines[0]!.trim()) lines.shift()
  if (lines.length && TYPES.includes(lines[0]!.trim().toLowerCase().replace(/[.:]$/, ''))) type = lines.shift()!.trim().replace(/[.:]$/, '')

  const paras: Para[] = []
  let cur: Seg[][] = []
  for (const line of lines) {
    if (!line.trim()) {
      if (cur.length) paras.push(cur)
      cur = []
    } else cur.push(lineSegs(line.trim(), counter))
  }
  if (cur.length) paras.push(cur)
  return { title, type, paras }
}

/** Tách cả nhóm: Part 7 có thể nhiều đoạn, chỗ trống Part 6 đánh số liên tục qua mọi đoạn */
export function parsePassages(text: string | null | undefined): Passage[] {
  const counter = { n: 0 }
  return (text ?? '').split(/\n-{3,}\n/).filter((p) => p.trim()).map((p) => parseOne(p, counter))
}

export const blankCount = (ps: Passage[]) => ps.reduce((s, p) => s + p.paras.flat(2).filter((g) => g.kind === 'blank').length, 0)

/**
 * Câu chứa chỗ trống thứ i, dùng làm dòng ngữ cảnh trong thẻ giải thích Part 6:
 * trả phần trước và sau chỗ trống trong cùng câu (cắt theo dấu . ! ?).
 */
export function blankContext(text: string | null | undefined, i: number): { before: string; after: string } | null {
  const flat = (text ?? '').replace(/\n-{3,}\n/g, '\n').replace(/\s+/g, ' ')
  const parts = flat.split(BLANK)
  if (i + 1 >= parts.length) return null
  const strip = (s: string) => s.replace(BLANK, '___')
  const before = parts.slice(0, i + 1).join('___')
  const after = parts.slice(i + 1).join('___')
  const cut = (s: string) => Math.max(s.lastIndexOf('. '), s.lastIndexOf('! '), s.lastIndexOf('? '))
  let start = cut(before)
  // Chỗ trống là cả một câu (dạng điền câu): lấy thêm câu ngay trước để có ngữ cảnh, giống bản gốc
  if (!before.slice(start + 1).trim() && start > 0) start = cut(before.slice(0, start))
  const endM = after.match(/[.!?](\s|$)/)
  return {
    before: strip(before.slice(start + 1)).trimStart(),
    after: strip(endM ? after.slice(0, endM.index! + 1) : after),
  }
}

/** Tên cấu trúc Part 7 theo số đoạn, khớp các nút lọc gốc */
export const STRUCTURE_LABEL: Record<number, string> = { 1: 'Đoạn đơn', 2: 'Đoạn đôi', 3: 'Đoạn ba' }
export const structureOf = (text: string | null | undefined) => Math.min(3, Math.max(1, (text ?? '').split(/\n-{3,}\n/).filter((p) => p.trim()).length))

/** Trích các cụm trong ngoặc kép của lời giải để "Soi vị trí trong bài" */
export function quotedPhrases(explanation: string | null | undefined): string[] {
  const out: string[] = []
  for (const m of (explanation ?? '').matchAll(/["“]([^"”]{8,})["”]/g)) out.push(m[1]!.trim().replace(/\.{3}|…/g, '').trim())
  return out
}
