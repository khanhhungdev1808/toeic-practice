/** "Dấu bưu thiếp": hoàn thành một lượt luyện Part nào thì nhận dấu của trạm đó (lưu trên máy) */
const KEY = 'part_stamps'
export const getStamps = (): number[] => JSON.parse(localStorage.getItem(KEY) ?? '[]')
export function addStamp(part: number) {
  const s = new Set(getStamps())
  s.add(part)
  localStorage.setItem(KEY, JSON.stringify([...s].sort()))
}
