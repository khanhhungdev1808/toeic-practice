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
- Đổi cấu trúc database thì tạo migration mới, không sửa migration cũ đã chạy.

## Quy ước frontend
- Gọi API qua instance `api` trong `src/api/client.ts` (tự gắn token, xử lý 401). Kiểu dữ liệu ở `src/api/types.ts`, khớp với Resource ở backend.
- Trạng thái đăng nhập ở `src/stores/auth.ts`. Route cần đăng nhập đánh dấu `meta: { auth: true }`.
- Dùng `useAsync` (`src/composables`) và `LoadingState` cho trang có tải dữ liệu.
- Màu và class dùng chung (`panel`, `btn-teal`, `btn-ghost`, `btn-pill`, `field`, `eyebrow`, `tag`, `airmail`, `stamp`...) định nghĩa trong `src/style.css`. Giao diện tham khảo theo toeicmaster.com.vn: nền xanh xám nhạt, teal #0f766e, phong cách bưu thiếp.
- Bố cục: trang trong app tự nằm trong `AppShell` (sidebar). Trang không cần sidebar đặt `meta.layout: 'landing'` hoặc `'bare'` trong router. Thêm mục menu ở `components/shell/navItems.ts`.
- Icon dùng `lucide-vue-next`. Component giao diện dùng chung ở `components/ui/` (SceneHero, PageTabs, SegTabs, Ring, EmptyState...).
- `npm run build` phải pass (không lỗi TypeScript) trước khi commit.

## Git
- Commit nhỏ, message tiếng Việt hoặc tiếng Anh ngắn gọn, mô tả *làm gì*.
- Không commit `.env`, `vendor/`, `node_modules/`, `database/database.sqlite`.
