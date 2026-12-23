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
  vocab: [
    { target: '.wiCtla_hero', image: 'khue-van', place: 'Khuê Văn Các', word: ['pavilion', 'lầu gác'], title: 'Phiên từ vựng', text: 'Số từ cần ôn và từ mới của phiên này. Khi lật thẻ, thử nhớ nghĩa trước rồi mới xem đáp án.' },
    { target: '.wiCtla_tabs', ...DONG_HO, word: ['woodblock print', 'tranh khắc gỗ'], title: 'Thử trí nhớ', text: 'Đổi sang Quiz để tự kiểm tra, hoặc Tra từ để xem nghĩa và ví dụ.', visit: { label: 'Mở Quiz', to: '/hoc/quiz' } },
    { target: '.sm0v6q_strip', ...HOI_AN, word: ['silk lantern', 'đèn lồng lụa'], title: 'Bài học, ngữ pháp, mẹo', text: 'Các thẻ này đưa bạn tới bài học theo Part, ngữ pháp và mẹo làm bài.', visit: { label: 'Mở bài học', to: '/hoc/bai-hoc' } },
    { target: '.sm0v6q_strip a[href="/hoc/so-tay"]', image: 'lai-thieu', place: 'Gốm Lái Thiêu', word: ['pottery', 'đồ gốm'], title: 'Ôn câu từng sai', text: 'Sau khi luyện, mở Sổ tay để tìm lại câu sai và làm lại trước khi đọc lời giải.', visit: { label: 'Mở Sổ tay', to: '/hoc/so-tay' } },
  ],
  lessons: [
    { target: '.zbRorW_postcard', ...HOI_AN, word: ['silk lantern', 'đèn lồng lụa'], title: 'Bài học gợi ý', text: 'Bưu thiếp này đưa bạn tới bài nên học tiếp theo.' },
    { target: '.NFXbNW_filterBar', ...HAI_PHONG, word: ['cargo ship', 'tàu chở hàng'], title: 'Tìm và lọc bài', text: 'Gõ từ khóa hoặc lọc để thu gọn danh sách bài.' },
    { target: '.NFXbNW_partStack', ...SA_PA, word: ['rice terraces', 'ruộng bậc thang'], title: 'Học theo từng Part', text: 'Mở một Part để thấy các dạng câu. Bấm một dạng để luyện đúng dạng đó.' },
  ],
  grammar: [
    { target: '.zbRorW_postcard', ...DONG_HO, word: ['woodblock print', 'tranh khắc gỗ'], title: 'Chủ điểm tiếp theo', text: 'Mở bài gợi ý để học quy tắc qua ví dụ rồi luyện ngay.' },
    { target: '.hcFylG_filterBar', ...HOI_AN, word: ['silk lantern', 'đèn lồng lụa'], title: 'Tra quy tắc', text: 'Tìm theo tên bài, hoặc lọc những chủ điểm cần củng cố.' },
    { target: '.hcFylG_progressRail', ...SA_PA, word: ['rice terraces', 'ruộng bậc thang'], title: 'Tiến độ từng chặng', text: 'Xem đã học bao nhiêu chủ điểm ở mỗi chặng.' },
  ],
  tips: [
    { target: '.NxOAia_head', image: 'khue-van', place: 'Khuê Văn Các', word: ['pavilion', 'lầu gác'], title: 'Thử sức với mẹo thi', text: 'Đọc một mẹo rồi áp dụng ngay vào câu hỏi. Mẹo đã đánh dấu được giữ lại để ôn.' },
    { target: '.NxOAia_toolbar', ...DONG_HO, word: ['woodblock print', 'tranh khắc gỗ'], title: 'Tìm mẹo cần ôn', text: 'Lọc theo Part, mốc điểm, hoặc chỉ xem các bẫy đề hay gặp.' },
  ],
  notebook: [
    { target: '.Qjk8aq_hero', ...DA_LAT, word: ['train ticket', 'vé tàu'], title: 'Sổ tay đang giữ', text: 'Từ bạn trả lời sai và câu làm sai đều về đây, kèm số mục ở mỗi khu.' },
    { target: '.Qjk8aq_tabs', ...HOI_AN, word: ['silk lantern', 'đèn lồng lụa'], title: 'Chọn thứ cần ôn', text: 'Đổi thẻ để xem từ, câu sai hoặc các mục đã lưu. Thử làm lại trước khi đọc lời giải.' },
  ],
  exam: [
    { target: '.wy9WBa_hero', ...HA_NOI, word: ['walking tour', 'chuyến đi bộ tham quan'], title: 'Thi thử 200 câu', text: '45 phút cho Nghe và 75 phút cho Đọc. Trong phòng thi không tra từ được, giống thi thật.' },
    { target: '.wy9WBa_formats', ...SA_PA, word: ['rice terraces', 'ruộng bậc thang'], title: 'Khi có ít thời gian', text: 'Thi riêng Nghe, Đọc, hoặc làm mini test.' },
    { target: '.wy9WBa_filterPanel', image: 'delta', place: 'Chợ nổi Cái Răng', word: ['floating market', 'chợ nổi'], title: 'Tìm lại một đề', text: 'Gõ tên đề hoặc lọc theo bộ đề và trạng thái. Kết quả đã nộp xem lại trong Tiến độ.' },
  ],
  account: [
    { target: '.VBdWPW_identity', image: 'khue-van', place: 'Khuê Văn Các', word: ['pavilion', 'lầu gác'], title: 'Thẻ học viên', text: 'Thông tin của bạn. Bấm "Sửa hồ sơ" để đổi tên hiển thị.' },
    { target: '.VBdWPW_sectionNav', ...DA_LAT, word: ['train ticket', 'vé tàu'], title: 'Các nhóm cài đặt', text: 'Mục tiêu (điểm, phút mỗi ngày, ngày thi), thành tích, giao diện và tài khoản nằm ở đây.' },
  ],
} satisfies Record<string, TourStep[]>
