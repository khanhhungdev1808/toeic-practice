# Kế hoạch dự án

Cập nhật lần cuối: 20/12/2026.

## Mục tiêu
Làm web luyện TOEIC (giao diện tham khảo toeicmaster.com.vn) để học stack Laravel API + Vue SPA phục vụ đi làm. Chạy local, chưa deploy.

## Đã quyết định
| Vấn đề | Quyết định | Lý do |
|---|---|---|
| Kiến trúc | Laravel REST API + Vue SPA tách riêng, không Inertia | Học thiết kế API, token, CORS: kiến trúc phổ biến khi đi làm |
| SEO | Chưa cần | Không deploy |
| Đăng nhập | Sanctum, token Bearer lưu ở localStorage | Đơn giản, đúng kiểu API tách riêng |
| Database | MySQL (Docker), SQLite khi test | MySQL phổ biến ở các công ty PHP tại Việt Nam |
| Dữ liệu | 285 câu Part 5 + 2.150 từ vựng trích từ bản clone (chủ trang cho phép) | Đề Full 200 câu và audio không có trong bản clone |
| Điểm | Bảng quy đổi ước tính, nội suy tuyến tính | ETS không công bố bảng chính thức |

## Tiến độ

### ✅ Giai đoạn 1 – Khung dự án (xong)
Laravel 13 + Sanctum, Vue 3 + Vite + TS + Tailwind, Docker MySQL, CI GitHub Actions.

### ✅ Giai đoạn 2 – Đăng nhập (xong)
Đăng ký, đăng nhập, đăng xuất, `/me`, chặn route theo quyền ở router, tự về trang đăng nhập khi token hết hạn (401).

### ✅ Giai đoạn 3 – Database và dữ liệu mẫu (xong)
Bảng: users, topics, words, user_words, questions, choices, tests, question_test, attempts, attempt_answers. Seeder nạp dữ liệu từ `backend/database/data/*.json`. 9 đề luyện Part 5 (30 câu / 15 phút).

### ✅ Giai đoạn 4 – Phòng thi và chấm điểm (xong)
Bắt đầu hoặc làm tiếp lượt chưa nộp, đồng hồ theo giờ server, lưu tạm localStorage, phím tắt, đánh dấu câu, tự nộp khi hết giờ, chấm điểm, xem lại có lời giải, lọc câu sai.

### ✅ Giai đoạn 5 – Tiến độ (xong)
Trang tiến độ: số lượt, tỉ lệ đúng, biểu đồ 10 lượt gần nhất, dạng câu yếu nhất, lịch sử.

### ✅ Giai đoạn 6 – Từ vựng (xong)
25 chủ đề, bảng từ, flashcard lật thẻ, phát âm bằng Web Speech API, lưu "đã thuộc".

### ✅ Giai đoạn 7 – Quản trị (xong, bản cơ bản)
CRUD câu hỏi (upload audio, ảnh) và đề thi (nhập ID câu theo thứ tự).

### ⏭️ Việc tiếp theo (gợi ý, theo thứ tự)
1. **Chạy dự án trên máy cá nhân** theo README. Ghi lại lỗi gặp phải.
2. **Đọc hiểu code** theo `docs/ARCHITECTURE.md`. Tự thử: thêm 1 field, 1 API, 1 test.
3. Bài tập tự làm (để học):
   - [ ] Đổi mật khẩu, sửa tên (API `PUT /me` + trang hồ sơ)
   - [ ] "Sổ tay câu sai": API trả các câu từng làm sai, trang ôn lại
   - [ ] Luyện theo dạng câu: chọn dạng → làm 10 câu ngẫu nhiên
   - [ ] Bảng xếp hạng theo tuần
   - [ ] Lặp lại ngắt quãng (spaced repetition) cho flashcard
4. Đề Full 200 câu: cần dữ liệu Part 1-4 (audio, ảnh) và Part 6-7 (đoạn văn, nhóm câu chung đoạn). Bảng `questions` đã có `passage`, `audio_path`, `image_path`. Câu chung một đoạn có thể cần thêm bảng `question_groups`.
5. Nâng cao: chấm Writing bằng AI (queue + API AI), đăng nhập Google (Socialite), test frontend (Vitest), deploy.

## Ghi chú cho phiên làm việc sau
- Đọc file này và `CLAUDE.md` trước khi làm.
- Ưu tiên để chủ dự án **tự code** các bài tập ở mục 3; Claude giải thích, gợi ý và review.
