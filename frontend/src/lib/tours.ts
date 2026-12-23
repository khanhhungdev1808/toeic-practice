/**
 * Nội dung nút "Hướng dẫn" của từng trang. `target` là CSS selector của phần cần chỉ vào;
 * nếu trang đổi class thì sửa ở đây. `visit` là nút phụ đưa thẳng tới mục đang nói tới.
 */
export type TourStep = {
  target: string
  title: string
  text: string
  image: string
  place: string
  word: [en: string, vi: string]
  visit?: { label: string; to: string }
}

const DA_LAT = { image: 'da-lat', place: 'Đà Lạt' }
const HA_NOI = { image: 'ha-noi', place: 'Hồ Gươm' }
const HOI_AN = { image: 'hoi-an', place: 'Phố cổ Hội An' }
const HAI_PHONG = { image: 'hai-phong', place: 'Cảng Hải Phòng' }
const DONG_HO = { image: 'dong-ho', place: 'Đông Hồ' }
const SA_PA = { image: 'sa-pa', place: 'Sa Pa' }

/** Mục trên menu: khớp cả sidebar (máy tính) lẫn thanh dưới (điện thoại) */
const menu = (to: string) => `nav a[href="${to}"]`

export const TOURS = {
  today: [
    { target: menu('/hom-nay'), ...HA_NOI, word: ['lake', 'hồ'], title: 'Hôm nay', text: 'Mỗi ngày bắt đầu ở đây: bấm "Học ngay" trên bưu thiếp để làm bước đang dở. Xong bước này, bước kế tiếp hiện ra.' },
    { target: menu('/hoc'), ...DONG_HO, word: ['woodblock print', 'tranh khắc gỗ'], title: 'Học', text: 'Từ vựng, bài học từng Part, ngữ pháp và mẹo. Câu làm sai nằm trong Sổ tay để ôn lại đúng hạn.', visit: { label: 'Mở mục Học', to: '/hoc' } },
    { target: menu('/luyen-tap'), ...HOI_AN, word: ['lantern', 'đèn lồng'], title: 'Luyện tập', text: 'Luyện Part 1–4 (nghe) và Part 5–7 (đọc), chấm và giải thích ngay sau mỗi câu.', visit: { label: 'Mở luyện tập', to: '/luyen-tap' } },
    { target: menu('/de-thi'), image: 'mui-dien', place: 'Mũi Điện', word: ['lighthouse', 'hải đăng'], title: 'Đề thi', text: 'Chọn một đề để thi thử. Nộp xong, mở từng câu sai đọc giải thích rồi mới làm đề mới.', visit: { label: 'Mở đề thi', to: '/de-thi' } },
    { target: menu('/tien-do'), ...DA_LAT, word: ['pine forest', 'rừng thông'], title: 'Tiến độ', text: 'Thống kê cho biết Part nào cần luyện thêm. Lộ trình học cho biết từng ngày nên làm gì.', visit: { label: 'Xem tiến độ', to: '/tien-do' } },
    { target: menu('/tai-khoan'), image: 'lai-thieu', place: 'Lái Thiêu', word: ['pottery', 'đồ gốm'], title: 'Tài khoản', text: 'Đổi điểm mục tiêu, ngày thi, thời gian học mỗi ngày và giao diện.', visit: { label: 'Mở tài khoản', to: '/tai-khoan' } },
  ],
  practice: [
    { target: '.iO-g2q_smartCard', ...DA_LAT, word: ['train ticket', 'vé tàu'], title: 'Bắt đầu từ gợi ý', text: 'Thẻ này chọn sẵn bài hợp với bạn lúc này, dựa trên những câu bạn đã làm.' },
    { target: '._3hhUVa_mapGrid', ...HAI_PHONG, word: ['cargo ship', 'tàu chở hàng'], title: 'Chọn Part cần luyện', text: 'Part 1–4 luyện nghe, Part 5–7 luyện đọc. Mở một Part rồi chọn dạng câu cần củng cố.' },
    { target: '.iO-g2q_extraSection', ...HOI_AN, word: ['silk lantern', 'đèn lồng lụa'], title: 'Tăng tốc và thử sức', text: 'Khi muốn đổi nhịp, thử các bài luyện ngắn ở đây.' },
  ],
  stats: [
    { target: '.mjCUuq_forecast', ...DA_LAT, word: ['train ticket', 'vé tàu'], title: 'Điểm dự đoán', text: 'Tính từ những câu bạn đã làm. Chưa đủ dữ liệu thì làm một đề hoặc luyện thêm, rồi quay lại so sánh.' },
    { target: '.mjCUuq_sectionHeader', ...HAI_PHONG, word: ['cargo ship', 'tàu chở hàng'], title: 'Độ chính xác 7 Part', text: 'Part nào tỉ lệ đúng thấp là phần đáng luyện trước.' },
    { target: '.CwmjMq_header', ...DONG_HO, word: ['woodblock print', 'tranh khắc gỗ'], title: 'Chủ điểm hay sai', text: 'Những dạng câu bạn mất điểm nhiều nhất. Mở ra để luyện đúng chỗ đó.' },
    { target: '.sm0v6q_strip a[href="/lo-trinh"]', image: 'khue-van', place: 'Khuê Văn Các', word: ['pavilion', 'lầu gác'], title: 'Lộ trình từng ngày', text: 'Vào đây để xem việc cần làm mỗi ngày cho tới ngày thi.', visit: { label: 'Mở lộ trình', to: '/lo-trinh' } },
  ],
  roadmap: [
    { target: '.ZYEe4a_todayHeader', ...DA_LAT, word: ['train ticket', 'vé tàu'], title: 'Việc cần làm hôm nay', text: 'Nhiệm vụ trong ngày và số phút còn lại. Làm thật thì nhiệm vụ tự được đánh dấu xong.' },
    { target: '[data-tour="weeks"]', ...SA_PA, word: ['rice terraces', 'ruộng bậc thang'], title: 'Lịch học từng tuần', text: 'Xem trước các ngày khác mà lịch hôm nay vẫn giữ nguyên.' },
    { target: '.ZYEe4a_editPlanBtn', ...HOI_AN, word: ['silk lantern', 'đèn lồng lụa'], title: 'Điều chỉnh lộ trình', text: 'Ngày thi hay quỹ thời gian thay đổi thì chỉnh ở đây. Ngày đã hoàn thành vẫn được giữ.' },
  ],
} satisfies Record<string, TourStep[]>
