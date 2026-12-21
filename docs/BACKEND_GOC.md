# Phân tích backend trang gốc (toeicmaster) và đối chiếu với dự án

Cách lấy: mở trang gốc bằng Playwright ở **chế độ khách** (không dùng tài khoản thật), đi qua các trang
chính và ghi lại mọi request gọi về server (bỏ file tĩnh `_next`, ảnh, font). Chỉ xem *hình dạng* dữ liệu
(tên trường), không lưu nội dung.

## 1. Kiến trúc trang gốc

| Phần | Trang gốc | Dự án mình |
|---|---|---|
| Khung | Next.js (React, render phía server + client) | Vue SPA + Laravel REST API |
| Đăng nhập | NextAuth: Google + **tài khoản khách** tự tạo (`guest-…@guest…invalid`), cookie phiên | Sanctum, token Bearer, email + mật khẩu |
| Câu hỏi | **File JSON tĩnh** `/data/toeicmaster/test12/part5.json`, có sẵn `correctAnswer` | Lưu trong MySQL, API **không trả đáp án** khi đang làm, chấm ở server |
| Chấm bài | Ở trình duyệt | Ở server (`ScoreService`, `AttemptController`) |
| Dữ liệu người học | Kiểu **local-first**: lưu ở trình duyệt rồi đồng bộ cả cục qua `GET/POST /api/sync` | Mỗi hành động gọi API riêng, lưu thành bảng (attempts, answers, user_words) |

Nhận xét: trang gốc tối ưu cho tốc độ (đề là file tĩnh, có CDN, chạy cả khi mạng chập chờn).
Đổi lại, ai mở DevTools cũng xem được đáp án. Dự án mình chấm ở server nên an toàn hơn và hợp với
mục tiêu học thiết kế API.

## 2. Các API của trang gốc

| API | Dùng để | Dự án mình |
|---|---|---|
| `GET /api/auth/session` | Lấy người dùng hiện tại | `GET /api/me` |
| `GET /api/sync`, `POST /api/sync` | Đồng bộ cả cục: lộ trình học, câu sai (`box`, `wrongCount`, `nextReviewDate`, `isMastered`)… | Tách thành `/me/mistakes`, `/me/stats`, `PUT /me` |
| `GET /api/leitner` | Hộp Leitner của từng từ (`box`, `lastReview`, `nextReview`, thêm `stability`/`difficulty` kiểu FSRS) | **Đã làm:** `user_words.box`, `next_review_at`, `POST /words/{id}/review` |
| `GET /api/exam-history` | Lịch sử thi: điểm thô/quy đổi Nghe-Đọc, điểm theo Part, Part yếu nhất, thời gian làm | `GET /attempts`, `GET /attempts/{id}` (đã có điểm theo Part) |
| `GET /api/actual-score` | Người học tự nhập điểm thi thật để đối chiếu | **Đã làm:** `/me/actual-scores` |
| `GET /api/prediction-accuracy` | Độ sát của điểm dự đoán so với điểm thật | **Đã làm:** `/score/accuracy` |
| `GET /api/tips` | Mẹo đã lưu / đã thuộc / đã xem | **Đã làm:** `/me/tips` |
| `POST /api/sync/lantern` | Lịch ôn lại các quy tắc ngữ pháp đã học | Chưa có |
| `POST /api/events` | Ghi sự kiện thống kê (analytics) | Không cần (chạy local) |
| `GET /api/plan`, `/api/pro/*`, `/api/community/*`, `/api/tests/reviews` | Gói Pro, lượt AI, cộng đồng, bình luận đề | Bỏ (không làm Pro, AI, cộng đồng) |

## 3. Đã làm theo trong lần này

1. **Ôn từ vựng theo hộp Leitner** (giống `/api/leitner`)
   - Migration `add_leitner_to_user_words_table`: thêm `box` (1-5) và `next_review_at`.
   - `app/Services/LeitnerService.php`: nhớ thì lên 1 hộp, quên thì về hộp 1; hộp 1→5 chờ 1, 2, 4, 7, 15 ngày.
   - `POST /api/words/{word}/review {remembered: bool}`; `PUT /progress` giữ nguyên ("Đã thuộc" vào hộp 5).
   - `GET /api/words/session` lấy các từ **đến hạn ôn** trước, rồi mới tới từ mới.
   - Frontend: flashcard, quiz, bắn từ gọi `reviewWord()`; Thư viện từ hiện đúng hộp (thanh 5 vạch).
   - Test: `tests/Feature/LeitnerReviewTest.php`.
2. **Ước tính số câu đúng cho điểm mục tiêu**: `GET /api/score/target?score=650` dùng chung bảng quy đổi
   với phần chấm đề (bảng "Lộ trình" ở trang chủ). Test: `ScoreTargetTest.php`.

3. **Luyện viết** (giống `/viet` và `/api/writing/attempts` của trang gốc)
   - Bảng `writing_tasks` (đề: `content` là phần được xem khi viết, `sample` là bài mẫu chỉ trả sau khi nộp)
     và `writing_submissions` (bài làm, kết quả kiểm tra máy, điểm và nhận xét AI).
   - `WritingCheckService`: kiểm tra không cần AI. Viết câu: có đủ 2 từ (chấp nhận -s/-ed/-ing), có đúng 1 câu;
     email/luận: đếm từ so với mức tối thiểu và mức nên đạt.
   - `ClaudeWritingGrader` (cài sau interface `WritingGrader`): gửi đề + bài (kèm tranh) cho Claude, nhận JSON
     theo schema cố định (điểm, nhận xét từng câu, câu sửa, mẹo). Test thay bằng bộ chấm giả nên không tốn tiền.
   - API: `GET /writing/tasks`, `GET /writing/tasks/{slug}`, `POST /writing/tasks/{slug}/check` (khách),
     `POST /writing/tasks/{slug}/submissions`, `POST /writing/submissions/{id}/grade` (giới hạn 10 lần/phút),
     `GET /writing/submissions[/{id}]` (chỉ chủ bài, người khác nhận 404).
   - Nhập đề: `php artisan toeic:import-writing` đọc `database/private-data/writing/writing.json` + `images/`.
   - Frontend: tab "Viết" trong Luyện tập, `/luyen-tap/viet?task=slug`. Test: `tests/Feature/WritingTest.php`.
   - Dịch câu Việt → Anh (A2/B1/B2): bảng `writing_translations`, `GET /writing/translations` (không kèm câu mẫu),
     `POST /writing/translations/{slug}/check` trả số từ khoá trúng, % từ trùng với câu mẫu, câu mẫu và mẹo.
     Dữ liệu ở `private-data/writing/translate.json`, nhập cùng lệnh `toeic:import-writing`.

4. **Câu sai ôn theo hộp Leitner** (giống `mistakes` trong `/api/sync` của trang gốc)
   - Bảng `mistake_reviews` (box, wrong_count, next_review_at, mastered_at); migration chuyển các câu sai cũ vào hộp 1.
   - Nộp bài thi → `MistakeService::recordWrong` đưa câu chọn sai vào hộp 1. Sổ tay: `POST /me/mistakes/{id}/review {selected}`
     (server tự chấm, đúng lên hộp, đúng ở hộp 5 là nắm vững, sai về hộp 1), `PUT /me/mistakes/{id} {mastered}`.
   - Test: `MistakeReviewTest.php`.
5. **Mẹo đã lưu lên server** (giống `/api/tips`): bảng `user_tips`, `GET /me/tips`, `PUT /me/tips/{question} {saved?, result?}`.
   Khách vẫn dùng localStorage; đăng nhập thì đẩy dữ liệu cũ lên server một lần.

6. **Điểm thi thật và độ sát dự đoán**
   - Bảng `actual_scores` (unique theo người + ngày thi). Lúc nhập lần đầu, chụp `predicted_score` = tổng điểm
     bài thi thử Full gần nhất trước ngày thi; sửa điểm sau đó không đổi dự đoán.
   - `GET/POST /me/actual-scores`, `DELETE /me/actual-scores/{id}` (chủ sở hữu), `GET /score/accuracy` (công khai):
     độ lệch tuyệt đối trung bình, chỉ công bố khi có từ 20 người. Test: `ActualScoreTest.php`.
   - Tiến độ: khối "Đã thi thật? Nhập điểm…" và bảng "Lịch sử bài viết"; phòng chờ thi: "Điểm ước lượng sát thi thật cỡ nào?".

7. **Chấm điểm và dự đoán đúng như trang gốc** (đọc từ mã JavaScript chấm điểm của trang gốc)
   - Bảng quy đổi: trang gốc tra theo **% câu đúng** từng kỹ năng (làm tròn 1%), mỗi kỹ năng một bảng 101 mức.
     `ScoreService` dùng đúng hai bảng đó (trước đây là bảng tự ước tính, lệch 5–20 điểm).
     Lượt thi cũ chấm lại bằng `php artisan toeic:rescore`.
   - Lượt thi hợp lệ để tính tiến bộ/dự đoán: đề đủ 200 câu, làm ≥ 80% số câu, điểm > 10. Cột mới `attempts.answered_count`.
   - Điểm dự đoán (`PredictionService`, trả trong `/me/stats` → `predicted`): lượt full hợp lệ gần nhất; chưa có thì
     ước lượng từ ≥ 50 câu đã làm (tách Nghe/Đọc rồi tra bảng); không đủ thì null. Điểm thi thật cũng chụp dự đoán theo quy tắc này.
   - Câu làm ở Luyện tập được lưu (`practice_answers`, ghi trong `/practice/check` khi đã đăng nhập) và tính vào
     số câu đã làm, tỉ lệ đúng theo dạng, ngày có học. Test: `PracticeProgressTest`, `ScoreServiceTest`.

## 4. Gợi ý bài tập tự làm (theo thứ tự dễ → khó)

- [ ] Xem lại nhận xét AI của một bài viết cũ (`GET /writing/submissions/{id}`) thay vì chỉ thấy điểm trong bảng lịch sử.
- [ ] Chấm AI chạy nền bằng queue (job + polling) thay vì chờ trong request.
- [ ] Thay lịch cố định 1-2-4-7-15 ngày bằng thuật toán FSRS (trang gốc có `stability`, `difficulty`).
