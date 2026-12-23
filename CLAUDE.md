# CLAUDE.md

Hướng dẫn cho Claude (và người) khi làm việc với repo này.

## Bối cảnh
- Chủ dự án là sinh viên năm 4, làm dự án để **học công nghệ phục vụ đi làm**. Ưu tiên code rõ ràng, có comment tiếng Việt giải thích *vì sao*, theo đúng quy ước của Laravel và Vue.
- Giao tiếp và comment bằng **tiếng Việt**. Tên biến, hàm, class bằng tiếng Anh.
- Chỉ chạy local, chưa deploy, nên không cần SEO.
- Kiến trúc đã chốt: **Laravel REST API + Vue SPA tách riêng, KHÔNG dùng Inertia** (để học thiết kế API, token, CORS).
- Kế hoạch và tiến độ ở `docs/PLAN.md`. Cập nhật file đó sau mỗi giai đoạn.

## Stack
- backend/: Laravel 13, PHP 8.3, Sanctum (token Bearer), MySQL 8 (Docker) hoặc SQLite, PHPUnit.
- frontend/: Vue 3 (Composition API, `<script setup lang="ts">`), Vite, TypeScript, Vue Router, Pinia, Axios, Tailwind CSS v4.

## Lệnh
- Backend: `cd backend && php artisan serve` · test: `php artisan test` · reset dữ liệu: `php artisan migrate:fresh --seed`
- Frontend: `cd frontend && npm run dev` · kiểm tra kiểu và build: `npm run build`
- Docker (cách chạy chính): `docker compose up -d --build` ở thư mục gốc. web :5173, api :8010, mysql :3316. Lệnh artisan: `docker compose exec api php artisan ...`
- Container api chạy `php -S` với router của Laravel, KHÔNG dùng `php artisan serve` (lệnh đó bỏ biến môi trường của compose như DB_HOST, APP_URL).

## Quy ước backend
- Controller API ở `app/Http/Controllers/Api`, admin ở `Api/Admin`. Controller mỏng: validate bằng Form Request (`app/Http/Requests`), định dạng JSON bằng API Resource (`app/Http/Resources`), logic tính toán đặt ở `app/Services`.
- Không bao giờ trả `answer` của câu hỏi khi người dùng đang làm bài: dùng `QuestionResource` (không đáp án) và `QuestionDetailResource` (có đáp án).
- Tài nguyên của người dùng (attempt) phải kiểm tra quyền sở hữu, trả 404 nếu không phải của mình.
- Mỗi tính năng mới cần test trong `tests/Feature`. Chạy `php artisan test` trước khi commit.
- Luyện viết: bài mẫu (`sample`) chỉ trả sau khi kiểm tra/nộp, giống quy tắc đáp án. AI chấm đi qua interface `App\Contracts\WritingGrader`; test bind bộ chấm giả, không gọi API thật.
- Đổi cấu trúc database thì tạo migration mới, không sửa migration cũ đã chạy.

## Quy ước frontend
- Gọi API qua instance `api` trong `src/api/client.ts` (tự gắn token, xử lý 401). Kiểu dữ liệu ở `src/api/types.ts`, khớp với Resource ở backend.
- Trạng thái đăng nhập ở `src/stores/auth.ts`. Route cần đăng nhập đánh dấu `meta: { auth: true }`.
- Admin chỉ quản trị: menu `ADMIN_NAV` (Tổng quan, Câu hỏi, Đề thi, Từ vựng, Chất lượng, Người dùng, Tài khoản), router đưa admin khỏi mọi trang học. Trang học mới không cần xử lý riêng cho admin.
- Dùng `useAsync` (`src/composables`) và `LoadingState` cho trang có tải dữ liệu.
- Giao diện dựng theo **markup và CSS gốc của toeicmaster.com.vn** (chụp bằng trình duyệt tự động), không tự vẽ:
  - CSS gốc đã lọc nằm ở `src/styles/tm.css` (bọc trong `@layer tm`). Template dùng đúng tên class gốc có hash (vd. `ulbD1q_score`, `mjCUuq_ticket`); class có dấu `-` phải để trong ngoặc kép khi dùng `:class`.
  - Hình minh hoạ gốc ở `public/journey/*.svg`, bản đồ ảnh theo Part ở `lib/places.ts` (`PARTS`, `partInfo`, `JOURNEY`).
  - Giữ thương hiệu riêng "TOEIC Practice" và `LogoMark`; không dùng tên hay linh vật của toeicmaster.
- Icon: `components/tm/TmIcon.vue` với path trong `lib/tmIcons.ts` (đối tượng `I`). Trình phát audio: `components/tm/TmAudio.vue`. Chế độ tập trung (ẩn sidebar): `composables/useFocusMode.ts`. Trạng thái chuyên đề luyện tập: `lib/practice.ts`.
- Giao diện (tối/sáng, màu chủ đề, cỡ chữ): `composables/useAppearance.ts`, đặt `data-theme`, `data-accent`, `data-font-size` lên `<html>`; bảng màu ở `lib/accents.ts`.
- Tìm nhanh (Ctrl+K): `components/shell/QuickSearch.vue` (markup gốc `_0KULLW_`), chỉ gắn một lần ở AppShell; nơi khác mở bằng `quickSearchOpen` (`composables/useQuickSearch.ts`). Thêm trang mới thì thêm vào danh sách `COMMANDS`.
- Đề thi: `views/ExamHubView.vue` (`/de-thi`), "Kho đề" `views/TestsView.vue` (`/de-thi/kho`). Kiểu thi `lc`/`rc`/`mini` khai báo ở `lib/testSources.ts` và phải khớp `SectionService` (backend); bộ câu chọn cố định, không ngẫu nhiên, vì lúc nộp và xem lại chọn lại từ đề.
- Lộ trình học: `views/RoadmapView.vue` (`/lo-trinh`), form và bản đồ chủ đề ở `components/roadmap/`. Lịch xếp ở backend (`StudyPlanService`); nhiệm vụ của một ngày được chốt khi ngày đó tới. Gộp dạng câu trùng nghĩa bằng `lib/topics.ts`.
- Tra từ khi nhấp đúp: `components/WordLookup.vue` (gắn ở App, tắt ở phòng thi), `DictionaryService`. Từ điển GPL của Hồ Ngọc Đức nạp bằng `php artisan dictionary:import`, không commit file từ điển.
- Nút "Hướng dẫn": nội dung từng bước ở `lib/tours.ts` (chỉ vào phần tử bằng CSS selector, đổi class thì sửa ở đó), hiển thị bằng `components/tour/PageTour.vue`.
- Mốc đạt của chuyên đề: `passMark(part)` trong `lib/practice.ts`, tính theo điểm mục tiêu (cách của trang gốc); cần đủ 10 câu mới xét đạt hay chưa. Số câu cần đúng cho mục tiêu lấy từ `GET /score/target`, không viết bảng riêng ở frontend.
- Ôn từ vựng: gọi `reviewWord(word, remembered)` (`lib/words.ts`), backend xếp hộp Leitner trong `LeitnerService`.
- Thanh tab theo khu: `PracticeTabs.vue` (Luyện tập), `views/learn/LearnTabs.vue` (Học); markup `sm0v6q_*`.
- Màn luyện Part: `views/practice/PartRun.vue`; Part 1, 2 tách ra `components/practice/Part1Card.vue`, `Part2Card.vue`. Chuyển động lấy từ CSS gốc (transition, keyframes), chỉ cần đổi class đúng lúc; giữ nguyên phần tử khi sang câu để màu chuyển mượt.
- Màn đọc Part 6, 7: `components/practice/ReadingSet.vue`, tách đoạn văn và lời giải bằng `lib/reading.ts`; "Ôn từ trong bài" ở `ClozeReview.vue`.
- Nhịp độ đoạn đọc (Part 6 "Ép giờ", Part 7 mục tiêu 1 phút/câu) đếm trong `PartRun.vue` (`setSeconds`), truyền vào ReadingSet qua prop `seconds`. Điểm dự đoán chỉ tính ở backend (`PredictionService`), frontend không tự tính.
- Công cụ nghe: Chép chính tả `components/practice/DictationPanel.vue` + `lib/dictation.ts`, Đọc nhại `ShadowPanel.vue`, lời thoại tải qua `lib/dialogue.ts`. API `/practice/dictation/{id}` (Part 1, 2) và `/practice/dictation/group/{id}` (Part 3, 4) chỉ trả chữ lời thoại, không bao giờ kèm đáp án hay bản dịch.
- Vì repo chứa CSS và hình của toeicmaster, **repo phải để Private**.
- `npm run build` phải pass (không lỗi TypeScript) trước khi commit.

## Git
- Commit nhỏ, message tiếng Việt hoặc tiếng Anh ngắn gọn, mô tả *làm gì*.
- Không commit `.env`, `vendor/`, `node_modules/`, `database/database.sqlite`.
