# TOEIC Practice

Web luyện thi TOEIC: **Laravel REST API** + **Vue 3 SPA**. Dự án học tập, chạy ở máy local.

**Người học**
- Học: từ vựng theo hộp Leitner, flashcard, quiz, ngữ pháp, mẹo thi, sổ tay câu sai, nhấp đúp tra từ.
- Luyện tập 7 Part (nghe, chép chính tả, đọc nhại, đọc hiểu) và luyện viết (chấm AI nếu có API key).
- Đề thi có đồng hồ, tự nộp, xem lại kèm lời giải; điểm dự đoán, tiến độ, lộ trình học; báo lỗi câu hỏi.

**Quản trị**
- Tổng quan, câu hỏi và đề thi, từ vựng (nhập CSV), chất lượng nội dung, người dùng.

Nhập cả đề (đến 200 câu) từ file JSON + audio bằng `php artisan toeic:import`.

| Trang chủ | Phòng thi |
|---|---|
| ![Trang chủ](docs/screenshots/home.png) | ![Phòng thi](docs/screenshots/exam.png) |
| **Kết quả** | **Flashcard** |
| ![Kết quả](docs/screenshots/result.png) | ![Flashcard](docs/screenshots/flashcard.png) |

```
toeic-practice/
├── backend/          Laravel 13 (REST API, Sanctum, MySQL)
├── frontend/         Vue 3 + Vite + TypeScript + Pinia + Vue Router + Tailwind
├── docs/             Kế hoạch, mô tả API và database
├── scripts/          Script trích dữ liệu từ bản clone giao diện
└── docker-compose.yml  MySQL cho môi trường dev
```

## Chạy bằng Docker (khuyên dùng)

Chỉ cần **Docker** (Docker Desktop có bật WSL integration cho Ubuntu) và **Git**. Không phải cài PHP, Composer, Node.

```bash
git clone <địa chỉ repo> toeic-practice && cd toeic-practice
docker compose up -d --build                       # lần đầu: build image, cài thư viện (vài phút)
docker compose logs -f api                         # đợi dòng "Development Server ... started", Ctrl+C để thoát
docker compose exec api php artisan db:seed        # nạp dữ liệu mẫu, chỉ chạy một lần
```

| Service | Địa chỉ trên máy | Vai trò |
|---|---|---|
| web | http://localhost:5173 | Vue (Vite dev server), sửa code là tự cập nhật |
| api | http://localhost:8010 | Laravel API |
| mysql | localhost:3316 (toeic / secret) | MySQL 8.4, kết nối bằng DBeaver, TablePlus... |

Cổng chọn khác các dự án Docker khác (3306, 8000, 8080...) để chạy song song được.

- Code được mount vào container (`./backend:/app`, `./frontend:/app`), sửa file trên máy là container thấy ngay.
- `backend/docker/entrypoint.sh` tự chạy khi container khởi động: `composer install` (lần đầu), tạo `.env` và `APP_KEY`, `migrate`, tạo link `public/storage`.
- Lệnh artisan chạy trong container: `docker compose exec api php artisan <lệnh>`.
- Sửa `Dockerfile` thì phải build lại: `docker compose up -d --build`.
- Tắt: `docker compose down` (dữ liệu MySQL vẫn giữ trong volume). Xóa sạch cả dữ liệu: `docker compose down -v`.
- uid trên máy không phải 1000 (xem bằng `id -u`): chạy `HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose up -d`.

## Chạy không dùng Docker (cài trực tiếp trên Ubuntu)

```bash
# PHP và các extension Laravel cần, Composer, Node.js 22
sudo apt update
sudo apt install -y git unzip php-cli php-mbstring php-xml php-curl php-mysql php-sqlite3 php-zip php-intl php-bcmath
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer && rm composer-setup.php
curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.40.3/install.sh | bash
source ~/.bashrc && nvm install 22

# Backend (terminal 1), dùng SQLite cho gọn
cd backend
composer install
cp .env.example .env
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/; /^DB_\(HOST\|PORT\|DATABASE\|USERNAME\|PASSWORD\)=/d' .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve                 # http://localhost:8000

# Frontend (terminal 2)
cd frontend
npm install
cp .env.example .env              # VITE_API_URL=http://localhost:8000/api
npm run dev                       # http://localhost:5173
```

Tài khoản mẫu (cả hai cách):

| Email | Mật khẩu | Quyền |
|---|---|---|
| student@example.com | password | học viên |
| admin@example.com | password | quản trị |

## Lệnh hay dùng

| Lệnh | Tác dụng |
|---|---|
| `php artisan dictionary:import` | Nạp từ điển cho tính năng nhấp đúp (chạy một lần) |
| `php artisan test` | Chạy test backend (Docker: `docker compose exec api php artisan test`) |
| `php artisan migrate:fresh --seed` | Xóa sạch database và nạp lại dữ liệu mẫu |
| `php artisan route:list --path=api` | Xem danh sách API |
| `php artisan tinker` | Gõ lệnh PHP trực tiếp với database |
| `php artisan toeic:import <thư mục> [--dry-run]` | Nhập một đề từ test.json + audio/ảnh ([định dạng](docs/IMPORT_FORMAT.md)) |
| `npm run build` | Kiểm tra kiểu TypeScript và build frontend |

## Tài liệu
- [docs/PLAN.md](docs/PLAN.md): lộ trình, đã làm gì, làm gì tiếp
- [docs/API.md](docs/API.md): danh sách API
- [docs/DATABASE.md](docs/DATABASE.md): thiết kế database
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md): giải thích kiến trúc, luồng đăng nhập, luồng làm bài
- [docs/IMPORT_FORMAT.md](docs/IMPORT_FORMAT.md): định dạng file đề và cách nhập đề

## Nguồn dữ liệu
Dự án học tập, phi thương mại, không liên quan đến toeicmaster.com.vn. Giao diện (CSS, hình ảnh), câu hỏi Part 5 và từ vựng được lấy từ trang đó (xem `scripts/extract_data.py`); bản quyền các nội dung này thuộc về chủ trang. Đề mẫu 7 Part do Claude tự soạn, audio tạo bằng giọng đọc máy (`scripts/generate_audio.py`). Đề lấy từ sách có bản quyền để trong `backend/database/private-data/` (không đưa lên GitHub). Điểm quy đổi chỉ là ước tính, không phải bảng chính thức của ETS.

## Deploy
Xem [docs/DEPLOY.md](docs/DEPLOY.md).
