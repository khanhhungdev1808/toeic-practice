#!/bin/sh
# Chuẩn bị Laravel mỗi lần container khởi động, rồi chạy lệnh chính (php artisan serve).
set -e
cd /app

# Lần đầu: cài thư viện PHP (thư mục vendor nằm trên máy nhờ volume, lần sau không cài lại)
[ -f vendor/autoload.php ] || composer install --no-interaction --prefer-dist

# Lần đầu: tạo .env và APP_KEY. Thông tin DB lấy từ biến môi trường trong docker-compose.yml
[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force

# Tạo/cập nhật bảng. Dữ liệu mẫu chạy riêng một lần: docker compose exec api php artisan db:seed
php artisan migrate --force

# Link public/storage -> storage/app/public để xem audio, ảnh. Dùng link tương đối để chạy được cả ngoài Docker
# (link tuyệt đối tạo từ máy, ví dụ /home/<user>/..., không tồn tại trong container nên tạo lại)
if [ ! -e public/storage ]; then
    rm -f public/storage
    ln -s ../storage/app/public public/storage
fi

exec "$@"
