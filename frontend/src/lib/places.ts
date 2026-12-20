/**
 * Mỗi Part TOEIC gắn với một địa danh Việt Nam và một tranh minh hoạ,
 * để giao diện có cảm giác "đi qua từng trạm" thay vì chỉ là Part 1, Part 2...
 */
export interface PartInfo {
  part: number
  name: string
  place: string
  img: string
  desc: string
  skill: 'listening' | 'reading'
}

export const PARTS: PartInfo[] = [
  { part: 1, name: 'Mô tả tranh', place: 'Chợ nổi Cái Răng', img: '/scenes/delta.svg', desc: 'Nhìn ảnh, nghe 4 câu, loại câu sai chi tiết.', skill: 'listening' },
  { part: 2, name: 'Hỏi – Đáp', place: 'Đà Lạt', img: '/scenes/da-lat.svg', desc: 'Nghe câu hỏi, chọn câu đáp tự nhiên nhất.', skill: 'listening' },
  { part: 3, name: 'Đoạn hội thoại', place: 'Gốm Lái Thiêu', img: '/scenes/lai-thieu.svg', desc: 'Nghe hội thoại, trả lời 3 câu mỗi đoạn.', skill: 'listening' },
  { part: 4, name: 'Bài nói ngắn', place: 'Cảng Hải Phòng', img: '/scenes/hai-phong.svg', desc: 'Thông báo, quảng cáo, tin nhắn thoại.', skill: 'listening' },
  { part: 5, name: 'Ngữ pháp & Từ vựng', place: 'Phố cổ Hội An', img: '/scenes/hoi-an.svg', desc: 'Điền từ vào câu: từ loại, thì, giới từ...', skill: 'reading' },
  { part: 6, name: 'Điền đoạn văn', place: 'Hồ Gươm', img: '/scenes/ha-noi.svg', desc: 'Điền từ và câu vào email, thông báo.', skill: 'reading' },
  { part: 7, name: 'Đọc hiểu văn bản', place: 'Sa Pa', img: '/scenes/sa-pa.svg', desc: 'Đoạn đơn, đoạn kép, đoạn ba.', skill: 'reading' },
]

/** Tranh gốc (thư mục public/journey) cho từng Part, dùng trong markup chép từ bản gốc */
export const JOURNEY: Record<number, string> = { 1: '/journey/delta.svg', 2: '/journey/da-lat.svg', 3: '/journey/lai-thieu.svg', 4: '/journey/hai-phong.svg', 5: '/journey/hoi-an.svg', 6: '/journey/ha-noi.svg', 7: '/journey/sa-pa.svg' }

export const partInfo = (n: number) => PARTS.find((p) => p.part === n) ?? PARTS[4]!

/** Tranh cho các trang lớn */
export const SCENES = {
  hoiAn: { img: '/scenes/hoai.svg', place: 'Phố cổ Hội An', note: 'Đèn lồng bên sông Hoài' },
  daLat: { img: '/scenes/railway.svg', place: 'Ga Đà Lạt', note: 'Lâm Đồng' },
  khueVan: { img: '/scenes/khue-van.svg', place: 'Khuê Văn Các', note: 'Hà Nội' },
  haLong: { img: '/scenes/ha-long.svg', place: 'Vịnh Hạ Long', note: 'Quảng Ninh' },
  haLongNight: { img: '/scenes/ha-long-dem.svg', place: 'Hạ Long về đêm', note: 'Quảng Ninh' },
  pottery: { img: '/scenes/hoa-lam.svg', place: 'Gốm Lái Thiêu', note: 'Bình Dương' },
  saiGon: { img: '/scenes/sai-gon.svg', place: 'Sài Gòn', note: 'TP. Hồ Chí Minh' },
  summit: { img: '/scenes/summit.svg', place: 'Đỉnh Fansipan', note: 'Lào Cai' },
  muiDien: { img: '/scenes/mui-dien.svg', place: 'Mũi Điện', note: 'Phú Yên' },
} as const
