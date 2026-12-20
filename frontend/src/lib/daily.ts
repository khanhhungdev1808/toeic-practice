/**
 * Tiện ích ngày tháng + đánh dấu "đã làm hôm nay" cho các bước không lưu trên server
 * (ví dụ luyện Part không tính giờ). Lưu trong localStorage theo ngày.
 */
export const todayKey = (d = new Date()) =>
  `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

export function markDone(task: string) {
  localStorage.setItem(`done_${task}_${todayKey()}`, '1')
}
export function isDone(task: string) {
  return localStorage.getItem(`done_${task}_${todayKey()}`) === '1'
}

const WEEKDAYS = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7']
export const weekdayShort = (d: Date) => WEEKDAYS[d.getDay()]!

/** "Thứ 2, 21/12" */
export function longDate(d = new Date()) {
  const wd = d.getDay() === 0 ? 'Chủ nhật' : `Thứ ${d.getDay() + 1}`
  return `${wd}, ${d.getDate()}/${d.getMonth() + 1}`
}

/** 7 ngày của tuần hiện tại, bắt đầu từ thứ 2 */
export function currentWeek(now = new Date()) {
  const monday = new Date(now)
  monday.setDate(now.getDate() - ((now.getDay() + 6) % 7))
  return Array.from({ length: 7 }, (_, i) => {
    const d = new Date(monday)
    d.setDate(monday.getDate() + i)
    return d
  })
}

export function greeting(d = new Date()) {
  const h = d.getHours()
  return h < 11 ? 'Chào buổi sáng' : h < 14 ? 'Chào buổi trưa' : h < 18 ? 'Chào buổi chiều' : 'Chào buổi tối'
}

/** Số ngày từ hôm nay tới ngày yyyy-mm-dd */
export function daysUntil(date: string) {
  const [y, m, d] = date.split('-').map(Number)
  const target = new Date(y!, m! - 1, d!)
  const start = new Date()
  start.setHours(0, 0, 0, 0)
  return Math.round((+target - +start) / 86400000)
}

export const timeAgo = (iso: string) => {
  const diff = (Date.now() - +new Date(iso)) / 1000
  if (diff < 3600) return `${Math.max(1, Math.round(diff / 60))} phút trước`
  if (diff < 86400) return `${Math.round(diff / 3600)} giờ trước`
  return `${Math.round(diff / 86400)} ngày trước`
}
