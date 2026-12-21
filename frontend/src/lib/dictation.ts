/**
 * Logic chép chính tả (tab "Chép chính tả" ở Part 1, 2), bắt chước cách bản gốc chọn ô trống và chấm.
 * Tách riêng khỏi component để dễ đọc và dễ viết test sau này.
 */

/** Từ chức năng: đọc lướt, nhẹ âm. Mức "Vừa" không che các từ này (giống bản gốc). */
const FUNCTION_WORDS = new Set(
  ('a an the is are was were be been being am do does did has have had will would can could should may might must ' +
    'to of in on at by for from with into onto over under up out off as and or but if so than that this these those ' +
    'it its they them their there he she his her we our you your i me my not no yes').split(' '),
)

export type Level = 'easy' | 'medium' | 'hard'
export const LEVEL_LABEL: Record<Level, string> = { easy: 'Dễ (1–2 từ)', medium: 'Vừa (40%)', hard: 'Khó (cả câu)' }

/** Tách câu thành từ (giữ dấu câu dính theo từ để hiển thị) */
export const words = (s: string) => s.trim().split(/\s+/).filter(Boolean)
/** Chuẩn hoá để so: chữ thường, bỏ dấu câu ở hai đầu, thống nhất dấu nháy */
export const norm = (w: string) => w.toLowerCase().replace(/[’`]/g, "'").replace(/^[^a-z0-9']+|[^a-z0-9']+$/g, '')
export const isFunctionWord = (w: string) => FUNCTION_WORDS.has(norm(w))

/** Số ngẫu nhiên cố định theo hạt giống: cùng câu thì luôn che cùng chỗ, đổi qua lại mức độ không bị nhảy */
function seeded(seed: number) {
  let s = seed % 2147483647 || 1
  return () => (s = (s * 16807) % 2147483647) / 2147483647
}

/**
 * Chọn vị trí các ô trống:
 * - Khó: mọi từ.
 * - Vừa: ceil(40% số từ) từ nội dung đầu tiên (bản gốc che theo thứ tự như vậy).
 * - Dễ: 1–2 từ nội dung chọn ngẫu nhiên theo hạt giống.
 */
export function blankIndexes(list: string[], level: Level, seed: number): number[] {
  if (level === 'hard') return list.map((_, i) => i)
  const content = list.map((w, i) => (isFunctionWord(w) || !norm(w) ? -1 : i)).filter((i) => i >= 0)
  if (level === 'medium') return content.slice(0, Math.ceil(list.length * 0.4))
  const rnd = seeded(seed)
  const pool = [...content]
  const pick: number[] = []
  const want = Math.min(pool.length, list.length >= 6 ? 2 : 1)
  while (pick.length < want) pick.push(pool.splice(Math.floor(rnd() * pool.length), 1)[0]!)
  return pick.sort((a, b) => a - b)
}

export type DiffToken =
  | { type: 'correct'; text: string }
  | { type: 'incorrect'; text: string; expected: string }
  | { type: 'missing'; expected: string }
  | { type: 'extra'; text: string }

/**
 * So câu gõ với câu chuẩn theo từng từ (khoảng cách chỉnh sửa Levenshtein trên mảng từ).
 * Nhờ căn chỉnh như vậy, thiếu 1 từ ở giữa chỉ báo đúng 1 chỗ "thiếu" thay vì làm sai lệch cả phần sau.
 */
export function diffWords(typed: string, expected: string): DiffToken[] {
  const a = words(typed)
  const b = words(expected)
  const A = a.map(norm)
  const B = b.map(norm)
  const n = a.length
  const m = b.length
  // d[i][j] = chi phí ít nhất để biến a[0..i) thành b[0..j)
  const d = Array.from({ length: n + 1 }, (_, i) => Array.from({ length: m + 1 }, (_, j) => (i === 0 ? j : j === 0 ? i : 0)))
  for (let i = 1; i <= n; i++)
    for (let j = 1; j <= m; j++)
      d[i]![j] = Math.min(d[i - 1]![j]! + 1, d[i]![j - 1]! + 1, d[i - 1]![j - 1]! + (A[i - 1] === B[j - 1] ? 0 : 1))
  // Lần ngược từ cuối để dựng danh sách token
  const out: DiffToken[] = []
  let i = n
  let j = m
  while (i > 0 || j > 0) {
    if (i > 0 && j > 0 && d[i]![j] === d[i - 1]![j - 1]! + (A[i - 1] === B[j - 1] ? 0 : 1)) {
      out.push(A[i - 1] === B[j - 1] ? { type: 'correct', text: b[j - 1]! } : { type: 'incorrect', text: a[i - 1]!, expected: b[j - 1]! })
      i--
      j--
    } else if (j > 0 && d[i]![j] === d[i]![j - 1]! + 1) {
      out.push({ type: 'missing', expected: b[j - 1]! })
      j--
    } else {
      out.push({ type: 'extra', text: a[i - 1]! })
      i--
    }
  }
  return out.reverse()
}

export type Finding = { chip: string; title: string; examples: string[]; tip: string }
export type Tone = 'good' | 'mid' | 'low'

/**
 * Nhận xét nhanh sau khi chấm chế độ Full, theo 3 nhóm lỗi như bản gốc:
 * - Nối âm: từ kết thúc bằng phụ âm, từ sau bắt đầu bằng nguyên âm, và một trong hai bị sai/thiếu.
 * - Từ đọc lướt: sai/thiếu từ chức năng (to, the, of...).
 * - Từ khoá: sai/thiếu từ nội dung.
 */
export function analyze(tokens: DiffToken[]): { tone: Tone; findings: Finding[] } {
  const expected = tokens.filter((t) => t.type !== 'extra')
  const okCount = expected.filter((t) => t.type === 'correct').length
  const ratio = expected.length ? okCount / expected.length : 1
  const tone: Tone = ratio >= 0.9 ? 'good' : ratio >= 0.6 ? 'mid' : 'low'
  const exp = (t: DiffToken) => (t.type === 'correct' ? t.text : t.type === 'extra' ? '' : t.expected)
  const wrong = (t: DiffToken) => t.type === 'incorrect' || t.type === 'missing'
  const show = (t: DiffToken) => (t.type === 'incorrect' ? `${t.text} → ${t.expected}` : `thiếu ${exp(t)}`)

  const linking: string[] = []
  for (let k = 0; k + 1 < expected.length; k++) {
    const x = expected[k]!
    const y = expected[k + 1]!
    if ((wrong(x) || wrong(y)) && /[bcdfghjklmnpqrstvwxz]$/i.test(norm(exp(x))) && /^[aeiou]/i.test(norm(exp(y)))) linking.push(`sót ${norm(exp(x))} ${norm(exp(y))}`)
  }
  const weak = expected.filter((t) => wrong(t) && isFunctionWord(exp(t)))
  const key = expected.filter((t) => wrong(t) && !isFunctionWord(exp(t)))

  const findings: Finding[] = []
  if (linking.length)
    findings.push({
      chip: 'Nối âm',
      title: 'Từ đọc dính liền hoặc rút gọn khiến tai nghe thành một âm',
      examples: linking.slice(0, 3),
      tip: 'Phụ âm cuối dính vào nguyên âm đầu từ sau (ví dụ sent out → "sen-tao"). Nghe lại cụm này rồi đọc nhại liền mạch.',
    })
  if (weak.length)
    findings.push({
      chip: 'Từ đọc lướt',
      title: `Bỏ sót ${weak.length} từ chức năng đọc rất nhẹ (to, the, of, for…)`,
      examples: weak.slice(0, 3).map(show),
      tip: 'Từ nối và giới từ thường bị nén thành âm "ơ" ngắn. Hãy nhớ cả cụm quen thuộc và kiểm tra lại ngữ pháp câu khi rà soát.',
    })
  if (key.length)
    findings.push({
      chip: 'Từ khóa',
      title: `Chưa nhận diện được ${key.length} từ nội dung chính`,
      examples: key.slice(0, 3).map(show),
      tip: 'Tra nghĩa các từ này ở mục Tra từ, sau đó bấm loa nghe lại câu chứa từ đó 2 lượt.',
    })
  return { tone, findings }
}
