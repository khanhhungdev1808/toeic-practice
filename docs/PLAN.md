# Kế hoạch dự án

Cập nhật lần cuối: 20/12/2026 (giai đoạn 8).

## Mục tiêu
Làm web luyện TOEIC (giao diện tham khảo toeicmaster.com.vn) để học stack Laravel API + Vue SPA phục vụ đi làm. Chạy local, chưa deploy.

## Đã quyết định
| Vấn đề | Quyết định | Lý do |
|---|---|---|
| Kiến trúc | Laravel REST API + Vue SPA tách riêng, không Inertia | Học thiết kế API, token, CORS: kiến trúc phổ biến khi đi làm |
| SEO | Chưa cần | Không deploy |
| Đăng nhập | Sanctum, token Bearer lưu ở localStorage | Đơn giản, đúng kiểu API tách riêng |
| Database | MySQL (Docker), SQLite khi test | MySQL phổ biến ở các công ty PHP tại Việt Nam |
| Dữ liệu | 285 câu Part 5 + 2.150 từ vựng trích từ toeicmaster.com.vn (bản quyền thuộc chủ trang) | Đề Full 200 câu và audio không có trong bản clone |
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

### ✅ Giai đoạn 8 – Nhập đề và nhóm câu (xong)
- Bảng `question_groups` cho Part 3, 4, 6, 7; cột `transcript` (chỉ hiện khi xem lại).
- Lệnh `php artisan toeic:import <thư mục> [--dry-run]` (`app/Services/TestImporter.php`): validate, báo lỗi từng câu, chạy lại không trùng. Định dạng: `docs/IMPORT_FORMAT.md`.
- Đề mẫu 17 câu đủ 7 Part (`database/data/example-test`), audio tạo bằng `scripts/generate_audio.py` (espeak-ng).
- Phòng thi: nhóm câu hiện audio/đoạn văn dùng chung, Part 6–7 chia 2 cột, phiếu trả lời chia theo Part. Trang kết quả hiện transcript và bản dịch.
- Quyết định: nhập đề bằng lệnh artisan, không làm trang upload (dự án một người dùng, chạy local).
- Đề lấy từ sách: để trong `database/private-data/` (đã .gitignore), chỉ dùng cá nhân.

### ✅ Giai đoạn 9 – Giao diện ứng dụng kiểu sidebar (xong)
- Bố cục mới: `components/shell/AppShell.vue` (sidebar thu gọn được, drawer trên điện thoại, tìm nhanh Ctrl/⌘K). Route chọn bố cục qua `meta.layout` (`bare` | mặc định là app; trang chủ tự dựng header/footer).
- Các khu: Hôm nay (`/hom-nay`), Học (`/hoc/*`: từ vựng, flashcard, bắn từ, quiz, tra từ, bài học, ngữ pháp, mẹo thi, sổ tay), Luyện tập (`/luyen-tap`, `/luyen-tap/part/:n`), Đề thi (`/de-thi`), Tiến độ (`/tien-do`), Tài khoản (`/tai-khoan`).
- API mới: `PUT /me` (mục tiêu điểm, phút/ngày, ngày thi), `/practice/part/{n}`, `/words`, `/words/random`, `/words/session`, `/me/mistakes`; `/me/stats` thêm streak, activity_days. Migration thêm cột mục tiêu vào `users`.
- Icon: ban đầu `lucide-vue-next`, nay thay bằng `TmIcon` (xem Giai đoạn 10). Ảnh minh hoạ ở `frontend/public/scenes/` và `frontend/public/journey/`. Thư viện tiện ích ở `src/lib/` (places, daily, words, categories, stamps).
- Trạng thái nhỏ phía trình duyệt (việc đã xong hôm nay, tem Part, kỷ lục, mẹo đã lưu) lưu trong localStorage.

### ✅ Giai đoạn 10 – Giao diện theo trang gốc (xong)
- Mở trang gốc bằng trình duyệt tự động (Playwright, chế độ khách), lấy nguyên markup, CSS và hình đang hiển thị; CSS lọc theo các class dùng vào `frontend/src/styles/tm.css`.
- Đã làm lại: trang chủ (Hạ Long động), sidebar, Hôm nay, Học (từ vựng, flashcard, bắn từ, quiz, tra từ, bài học, ngữ pháp, mẹo, sổ tay), Luyện tập (gợi ý, trang Part, màn làm bài, Phản xạ 5 câu, ngân hàng Part 5), Đề thi (kho đề, phòng chờ, phòng thi, kết quả), Tiến độ, Tài khoản.
- Backend: `/practice/part/{n}?test=slug` (luyện 1 Part của 1 đề), `/tests` trả số câu theo Part, `/me/stats` tính ngày học trong 12 tuần.
- Repo phải để **Private** vì có CSS và hình của trang gốc.

### ✅ Giai đoạn 11 – Rà giao diện lần cuối + học theo backend gốc (xong)
- Menu bánh răng (chế độ tối, 8 màu chủ đề, cỡ chữ, nền giấy ấm) theo markup gốc: `useAppearance`, `PersonalPopover`, mục "Giao diện" trong Tài khoản.
- Trang chủ, Đăng nhập, Đăng ký dựng lại bằng markup gốc (`jke6-a_*`, `wF2LAW_*`, `WjAWKq_*`, `aydn6q_*`). `/tu-vung/:slug` mở Thư viện từ đã lọc chủ đề.
- Phân tích API trang gốc: xem `docs/BACKEND_GOC.md`. Đã làm: hộp Leitner cho từ vựng (`POST /words/{id}/review`), `GET /score/target`.

### ✅ Giai đoạn 12 – Luyện viết (xong)
- Danh sách đề và trang làm bài dựng theo markup gốc (`JWTDEa_*`, `FARPzq_*`, `gzIYeG_*`): viết câu theo tranh, trả lời email, bài luận.
- Không cần AI: đồng hồ "tính từ khi gõ", bản nháp tự lưu, kiểm tra máy, bài mẫu, tự chấm theo tiêu chí ETS.
- Có AI: nút "AI chấm bài" gọi Claude qua `anthropic-ai/sdk`, cần `ANTHROPIC_API_KEY` trong `backend/.env` (tốn phí theo token).
- Dịch câu cơ bản (18 câu A2/B1/B2): khung ở cuối trang Luyện viết, chấm đối chiếu từ khoá ở server.
- Đề, câu dịch và tranh để trong `database/private-data/writing` (không commit), nhập bằng `toeic:import-writing`.

### ✅ Giai đoạn 13 – Học, Đề thi, Tiến độ theo backend gốc (xong)
- Sổ tay: câu sai ôn theo hộp Leitner ở server (`mistake_reviews`), tự vào sổ khi nộp bài thi.
- Mẹo: lưu mẹo và kết quả kiểm tra lên server (`user_tips`), khách vẫn dùng localStorage.
- Tiến độ: nhập điểm thi thật, so với dự đoán; lịch sử bài viết. Phòng chờ thi: độ sát của điểm ước lượng.

### ✅ Giai đoạn 14 – Chuyển động và màn Part 1, 2 theo bản gốc (xong)
- Đo chuyển động thật trên trang gốc bằng `document.getAnimations()` rồi so với app: chọn đáp án, sang câu, phát audio.
- Part 1 (`Part1Card.vue`, `JxckKq_*`) và Part 2 (`Part2Card.vue`, `fwTVeG_*`) có bố cục riêng: tab Làm bài / Xem lời thoại,
  lời thoại tương tác có bản dịch (`ListenTranscript.vue`, tách dòng ở `lib/transcript.ts`), nút Lưu mẹo.
- Part 2 chỉ mở đáp án khi audio đã phát. Sang câu thì audio tự phát. Mở lời thoại trước khi chọn = bỏ qua câu đó.

### ✅ Giai đoạn 15 – Chép chính tả Part 1, 2 (xong)
- API `GET /practice/dictation/{question}` (`TranscriptService`) chỉ trả chữ từng dòng lời thoại, không có đáp án, bản dịch hay giải thích,
  nên chép trước khi chọn đáp án không bị tính là bỏ qua. Test: `DictationTest`.
- `DictationPanel.vue` (markup `DrqCMa_*`, `O6Kxnq_*`): Điền từ khuyết 3 mức (Dễ 1–2 từ, Vừa 40% từ nội dung, Khó cả câu), gợi ý chữ cái đầu,
  mở từng từ; Chép cả câu có khung độ dài từ, gợi ý 3 từ đầu, so khớp từng từ (Levenshtein) và nhận xét lỗi (nối âm, từ đọc lướt, từ khoá).
  Logic thuần ở `lib/dictation.ts`.
- Chưa làm: mức "Chép cả đoạn", XP. Nghe từng dòng dùng giọng máy (Web Speech) vì audio gốc không cắt theo câu.

### ✅ Giai đoạn 16 – Công cụ nghe Part 3, 4 (xong)
- API `GET /practice/dictation/group/{group}` (`TranscriptService::dialogue`): lời thoại theo lượt nói (W/M), bỏ câu dẫn
  "Questions … refer to", không trả bản dịch, đáp án hay lời giải.
- Thẻ đoạn có hàng nút Chép chính tả / Đọc nhại / Đọc trước 8s / Xem lời thoại; bấm vào thì chuyển sang thanh tab
  (`cVP28G_modeTabs`) giống bản gốc. Lời thoại cho xem trước khi nộp (kèm cảnh báo), không tính bỏ qua.
- Chép chính tả dùng lại `DictationPanel` (thêm mức "Chép cả đoạn"). Bài nói Part 4 tự chia từng câu (`lib/dialogue.ts`).
- Đọc nhại (`ShadowPanel.vue`, `ILFpcG_*`): nghe / nghe chậm / đọc cùng bằng giọng máy, "Nói lại" nhận giọng nói
  (SpeechRecognition của Chrome/Edge) rồi tô từ đúng / nghe nhầm / thiếu, "Thu giọng" ghi âm để tự nghe lại.
- "Đọc trước 8s": bật/tắt, lưu ở localStorage; mỗi set mới đếm ngược rồi tự phát audio. Audio Part 3, 4 tua 3 giây.
- Sửa test Leitner hỏng lúc 0h–7h sáng giờ Việt Nam (so ngày khác múi giờ).

### ✅ Giai đoạn 17 – Đánh dấu câu để ôn lại (xong)
- Nút "Đánh dấu để ôn lại sau" (`BookmarkButton.vue`, `haIWha_btn`) ở Part 1, 2, 5 và từng câu Part 3, 4, 6, 7, đúng vị trí bản gốc.
- Câu đánh dấu vào Sổ tay, ôn theo hộp Leitner như câu sai: cột `bookmarked_at` trong `mistake_reviews` (migration mới),
  API `GET /me/bookmarks`, `PUT /me/bookmarks/{question}`. Bỏ đánh dấu câu chưa từng sai thì xoá khỏi sổ. Test: `BookmarkTest`.

### ✅ Giai đoạn 18 – Màn đọc Part 6, 7 theo bản gốc (xong)
- `components/practice/ReadingSet.vue`: đoạn văn bên trái, phiếu trả lời bên phải (CSS gốc `_7lfKXa_*` cho Part 6, `bUxhVG_*` cho Part 7).
- `lib/reading.ts` tách chữ thuần trong DB: chỗ trống `___(N)___` thành ô số bấm được, tiêu đề "Questions … refer to …",
  loại văn bản (E-mail, Notice…), in đậm To:/From:, tên người nhắn "[9:41 A.M.]"; Part 7 nhiều đoạn ngăn bằng `---`.
- Cỡ chữ A-/A+ và "Giấy ấm" (lưu localStorage, `data-reading-paper` trên `<html>`); Part 7 có "Tô vàng" và lọc Đoạn đơn/đôi/ba.
- Nộp xong: ô trống hiện đáp án (đúng xanh, sai gạch), "Giải thích chi tiết" theo thẻ từng câu, "Song ngữ",
  Part 7 có "Soi vị trí trong bài" (tìm cụm trích dẫn của lời giải trong bài đọc).
- "Lưu ý về B": tách dòng "- (B) ..." có sẵn trong lời giải (`splitExplanation`), hiện riêng như bản gốc.
- "Ôn từ trong bài" (Part 7, `ClozeReview.vue`, `qYgelG_*`): che 4 từ trong bài, gợi ý chữ cái đầu, chấm, xem đáp án,
  lưu từ sai vào sổ từ. Từ che ưu tiên từ có trong kho, tra bằng API mới `POST /words/lookup` (test `WordLookupTest`).

### ✅ Giai đoạn 19 – Điểm, dự đoán và nhịp độ theo bản gốc (xong)
- Backend: bảng quy đổi điểm 101 mức theo % (`ScoreService`), lưu câu luyện tập (`practice_answers`), điểm dự đoán theo quy tắc gốc (`PredictionService`: đề full hợp lệ ≥ 80% câu đã làm, hoặc ≥ 50 câu luyện). Lệnh `php artisan toeic:rescore` tính lại điểm các lượt cũ.
- Part 6: thanh nhịp độ (Nhanh / Đúng chuẩn / Chậm, mục tiêu 2:00 mỗi đoạn) và "Ép giờ" đếm ngược 120s, hết giờ tự nộp.
- Part 7: thời gian so với mục tiêu 1 phút/câu ở thanh trên, "Tốc độ: Ns/câu" sau khi nộp, ghim "Bằng chứng" (chạm câu trong bài) và nhận xét trúng/trượt so với cụm trích trong lời giải.
- Trang kết quả đề thi: "Ôn từ trong câu sai" (`components/exam/WrongWordsTicket.vue`) với Flashcard / Quiz ngay trên trang, ghi kết quả vào hộp Leitner.

### ⏭️ Việc tiếp theo (gợi ý, theo thứ tự)
1. **Chạy dự án trên máy cá nhân** theo README. Ghi lại lỗi gặp phải.
2. **Đọc hiểu code** theo `docs/ARCHITECTURE.md`. Tự thử: thêm 1 field, 1 API, 1 test.
3. Bài tập tự làm (để học):
   - [ ] Đổi mật khẩu (sửa tên và mục tiêu đã có ở `PUT /me`)
   - [ ] Bảng xếp hạng theo tuần
   - [x] ~~Lặp lại ngắt quãng cho flashcard~~ (đã làm bằng hộp Leitner)
   - [ ] Các bài tập trong `docs/BACKEND_GOC.md` mục 4
4. Đề Full 200 câu: chuyển đề từ sách vào `database/private-data/<tên đề>/test.json` theo `docs/IMPORT_FORMAT.md`, chạy `toeic:import`. Hoặc nhờ Claude soạn đề Reading/Listening mới.
5. Nâng cao: chấm Writing chạy nền bằng queue, đăng nhập Google (Socialite), test frontend (Vitest), deploy.

## Ghi chú cho phiên làm việc sau
- Đọc file này và `CLAUDE.md` trước khi làm.
- Ưu tiên để chủ dự án **tự code** các bài tập ở mục 3; Claude giải thích, gợi ý và review.

## Giai đoạn 20: Trang "Đề thi" đầy đủ như trang gốc
- [x] `/de-thi`: thẻ thi thử full, bài vừa làm, thi riêng Nghe / Đọc / Mini test, kết quả của mình, danh sách đề có lọc theo bộ, tìm kiếm, trạng thái, phân trang 9 đề
- [x] "Kho đề" chuyển thành trang con `/de-thi/kho`
- [x] Backend: cột `attempts.section` (full, lc, rc, mini); `SectionService` chọn câu cố định; điểm cao nhất và trạng thái đề chỉ tính lượt thi cả đề
- Không làm: hướng dẫn từng bước, thi hằng tháng, rủ bạn thi, nhận xét và bảng điểm người khác (cần cộng đồng)

## Giai đoạn 21: Mốc đạt theo điểm mục tiêu
- [x] Mốc đạt của chuyên đề tính theo mục tiêu và độ khó từng Part (trước đây cố định 80%), cần đủ 10 câu
- [x] Trang Hôm nay lấy số câu cần đúng từ `/score/target`
- [x] Trang "Lộ trình học": làm ở giai đoạn 22

## Giai đoạn 22: Lộ trình học
- [x] `/lo-trinh`: nhiệm vụ hôm nay, lịch tuần, buổi kế tiếp, điểm số và tiến độ, bản đồ chủ đề, lịch từng tuần, form chỉnh sửa
- [x] Backend: `study_plans`, `study_plan_days`, `StudyPlanService`; nhiệm vụ tự tính hoàn thành từ hoạt động thật
- Không làm: gói Pro, xếp hạng, bộ 33 dấu sưu tầm, nút hướng dẫn, chọn luyện thêm Speaking/Writing

## Giai đoạn 23: Nhấp đúp tra từ
- [x] Popup tra từ Anh–Việt (markup gốc u3j9Mq_*), phát âm US/UK, lưu vào Flashcards
- [x] Từ điển offline ~108.000 mục: `php artisan dictionary:import`
- [x] Tắt trong phòng thi

## Giai đoạn 24: Hướng dẫn từng trang
- [x] Nút "Hướng dẫn" ở Hôm nay, Luyện tập, Tiến độ, Lộ trình, Học (từ vựng, bài học, ngữ pháp, mẹo, sổ tay), Đề thi, Tài khoản (markup gốc _4qwFvq_*)
- Không làm: linh vật và nút đổi tiếng Anh của trang gốc

## Giai đoạn 25: Tách khu quản trị
- [x] Admin chỉ có Câu hỏi, Đề thi, Tài khoản (giao diện, tài khoản); bỏ các trang học, tra từ, hướng dẫn
- [x] Sửa đoạn văn / audio dùng chung của nhóm câu (`/admin/nhom/:id`), xem trước câu hỏi
- [x] Chọn câu cho đề bằng tìm kiếm, sắp theo khối nhóm, cảnh báo thiếu dữ liệu và đề đã có người làm
- [x] Sửa lỗi xóa trắng một ô trong form câu hỏi nhưng không lưu
- [x] Đợt 2: Tổng quan (`/admin`), Người dùng (tiến độ, khóa, đặt lại mật khẩu tạm); câu hỏi chuyển sang `/admin/cau-hoi`
- [x] Đợt 3: nút "Báo lỗi câu này" (`question_reports`), trang Chất lượng (báo lỗi, câu từ 5 lượt có ≥70% sai), trang Từ vựng (chủ đề, từ, nhập CSV)

## Giai đoạn 26: Rà soát trước khi học
- [x] Chạy migrate, seed, test và mở mọi trang trên MySQL
- [x] Docker cho upload tới 25MB (PHP mặc định 2MB); đề ẩn không luyện được; vá `league/commonmark`
- [x] Viết lại `API.md`, `DATABASE.md`, phần giới thiệu trong README; định dạng code bằng Pint

## Giai đoạn 27: Chuẩn bị deploy
- [x] `docker-compose.prod.yml` (PHP-FPM, Caddy tự cấp HTTPS, MySQL không mở cổng), hướng dẫn `docs/DEPLOY.md`
- [x] Không tạo tài khoản mẫu ở production, lệnh `app:create-admin`, tắt đăng ký được, giới hạn tần suất API và lượt AI chấm
- [ ] Chưa deploy lên server thật; còn chờ giải quyết quyền sử dụng nội dung lấy từ trang gốc
