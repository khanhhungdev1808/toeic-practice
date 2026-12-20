/**
 * Nhãn tiếng Việt cho các dạng câu (category). Dữ liệu nhập từ nhiều nguồn nên có cả
 * tên tiếng Anh (Word Form...) lẫn tiếng Việt (Từ loại...). Không có trong bảng thì giữ nguyên tên.
 */
const LABELS: Record<string, { vi: string; hint?: string }> = {
  'Word Form': { vi: 'Chọn từ loại theo vị trí', hint: 'Danh, động, tính, trạng từ' },
  'Từ loại': { vi: 'Chọn từ loại theo vị trí', hint: 'Danh, động, tính, trạng từ' },
  Pronoun: { vi: 'Đại từ trong câu', hint: 'I, me, my, mine, myself' },
  'Đại từ': { vi: 'Đại từ trong câu', hint: 'I, me, my, mine, myself' },
  'Preposition & Conjunction': { vi: 'Giới từ và liên từ', hint: 'Prepositions & conjunctions' },
  Preposition: { vi: 'Giới từ', hint: 'in, on, at, by, during...' },
  'Giới từ': { vi: 'Giới từ', hint: 'in, on, at, by, during...' },
  Conjunction: { vi: 'Liên từ', hint: 'although, because, unless...' },
  'Liên từ': { vi: 'Liên từ', hint: 'although, because, unless...' },
  'Correlative Conjunction': { vi: 'Liên từ tương quan', hint: 'both...and, either...or' },
  Transition: { vi: 'Từ nối giữa các câu', hint: 'however, therefore...' },
  'Verb Form': { vi: 'V-ing, to V và phân từ', hint: 'Gerunds, infinitives & participles' },
  'Verb Tense': { vi: 'Thì của động từ', hint: 'Verb tense' },
  Tense: { vi: 'Thì của động từ', hint: 'Verb tense' },
  'Thì động từ': { vi: 'Thì của động từ', hint: 'Verb tense' },
  'Verb Tense & Voice': { vi: 'Thì và thể bị động', hint: 'Tense & passive voice' },
  'Tense & Voice': { vi: 'Thì và thể bị động', hint: 'Tense & passive voice' },
  'Verb Tense, Voice & Aspect': { vi: 'Thì và thể bị động', hint: 'Tense & passive voice' },
  'Bị động': { vi: 'Câu bị động', hint: 'Passive voice' },
  'Relative Clause': { vi: 'Mệnh đề quan hệ', hint: 'who, which, that, whose' },
  'Mệnh đề quan hệ': { vi: 'Mệnh đề quan hệ', hint: 'who, which, that, whose' },
  'Sentence Structure': { vi: 'Cấu trúc câu', hint: 'Sentence structure' },
  'Sentence Structure & Agreement': { vi: 'Cấu trúc câu và hoà hợp', hint: 'Structure & agreement' },
  'Subject-Verb Agreement': { vi: 'Hoà hợp chủ ngữ – động từ', hint: 'Subject-verb agreement' },
  Comparative: { vi: 'Các dạng so sánh', hint: 'Comparatives & superlatives' },
  'So sánh': { vi: 'Các dạng so sánh', hint: 'Comparatives & superlatives' },
  Quantifier: { vi: 'Lượng từ và từ hạn định', hint: 'Quantifiers & determiners' },
  Participle: { vi: 'Phân từ', hint: 'V-ing / V3 làm tính từ' },
  'Participle Clause': { vi: 'Mệnh đề phân từ', hint: 'Rút gọn mệnh đề' },
  'Special Structure': { vi: 'Cấu trúc đặc biệt', hint: 'Đảo ngữ, giả định...' },
  Vocabulary: { vi: 'Từ vựng', hint: 'Chọn từ đúng nghĩa' },
  'Business Vocabulary': { vi: 'Từ vựng công sở', hint: 'Business vocabulary' },
  'Vocabulary in Context': { vi: 'Từ vựng theo ngữ cảnh', hint: 'Vocabulary in context' },
  Collocation: { vi: 'Cụm từ cố định', hint: 'Collocations' },
}

export const catLabel = (c: string | null) => (c ? LABELS[c]?.vi ?? c : 'Khác')
export const catHint = (c: string | null) => (c ? LABELS[c]?.hint ?? '' : '')

/** Dạng câu về từ vựng (không phải ngữ pháp) */
export const isVocabCategory = (c: string | null) => !!c && /vocab|collocation|từ vựng/i.test(c)
