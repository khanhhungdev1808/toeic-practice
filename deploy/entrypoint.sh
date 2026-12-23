#!/bin/sh
# Chạy mỗi lần container app khởi động
set -e
cd /app

# Thiếu APP_KEY thì dừng ngay, đừng chạy một app không mã hóa được
[ -n "$APP_KEY" ] || { echo "Thiếu APP_KEY trong deploy/.env.prod" >&2; exit 1; }

php artisan migrate --force
# Gộp cấu hình và route thành file cache cho nhanh
php artisan config:cache
php artisan route:cache

exec "$@"
