import { reactive, watch } from 'vue'
import { ACCENTS } from '@/lib/accents'

/**
 * Cài đặt giao diện: chế độ sáng/tối, màu chủ đề, cỡ chữ, nền giấy ấm khi đọc.
 * Cách áp dụng giống trang gốc: gắn thuộc tính lên <html> (data-theme, data-accent,
 * data-font-size, data-reading-paper) và ghi đè biến --primary... bằng style inline.
 * CSS gốc (tm.css) đã có sẵn bảng màu cho [data-theme=dark] và các cỡ chữ.
 * Lưu ở localStorage vì đây là tuỳ chọn của từng trình duyệt, không cần lên server.
 */
export type ThemeMode = 'light' | 'dark' | 'system'
export type AccentKey = (typeof ACCENTS)[number]['key']
export type FontSize = 'sm' | 'md' | 'lg' | 'xl'

const KEY = 'appearance'
const saved = JSON.parse(localStorage.getItem(KEY) ?? '{}')

const state = reactive({
  theme: (saved.theme ?? 'light') as ThemeMode,
  accent: (saved.accent ?? 'evergreen') as AccentKey,
  fontSize: (saved.fontSize ?? 'md') as FontSize,
  warmPaper: Boolean(saved.warmPaper),
})

const media = window.matchMedia('(prefers-color-scheme: dark)')
const isDark = () => state.theme === 'dark' || (state.theme === 'system' && media.matches)

// Các biến mà màu chủ đề ghi đè, để xoá sạch khi đổi màu
const ACCENT_VARS = [...new Set(ACCENTS.flatMap((a) => [...Object.keys(a.light), ...Object.keys(a.dark)]))]

function apply() {
  const el = document.documentElement
  const dark = isDark()
  if (dark) el.dataset.theme = 'dark'
  else delete el.dataset.theme

  const accent = ACCENTS.find((a) => a.key === state.accent) ?? ACCENTS[0]
  ACCENT_VARS.forEach((v) => el.style.removeProperty(v))
  if (accent.key === 'evergreen') delete el.dataset.accent
  else {
    el.dataset.accent = accent.key
    Object.entries(dark ? accent.dark : accent.light).forEach(([k, v]) => el.style.setProperty(k, v))
  }

  if (state.fontSize === 'md') delete el.dataset.fontSize
  else el.dataset.fontSize = state.fontSize
  if (state.warmPaper) el.dataset.readingPaper = 'warm'
  else delete el.dataset.readingPaper
}

watch(state, () => {
  localStorage.setItem(KEY, JSON.stringify(state))
  apply()
})
// Chế độ "Theo máy": đổi theo hệ điều hành ngay khi người dùng đổi
media.addEventListener('change', () => state.theme === 'system' && apply())

/** Gọi một lần ở main.ts để áp dụng trước khi vẽ trang (tránh nháy màu) */
export const initAppearance = apply

export function useAppearance() {
  return { state, isDark, accents: ACCENTS }
}
