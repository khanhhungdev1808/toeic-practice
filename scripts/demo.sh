#!/usr/bin/env bash
# Bật/tắt bản demo công khai tạm thời. Hướng dẫn: docs/DEPLOY.md
#   ./scripts/demo.sh          bật, in ra link
#   ./scripts/demo.sh accounts tạo 1 admin và 2 học viên, mật khẩu ngẫu nhiên
#   ./scripts/demo.sh password đổi mật khẩu một tài khoản theo ý bạn
#   ./scripts/demo.sh admin    tạo thêm tài khoản quản trị với email của bạn
#   ./scripts/demo.sh stop     tắt (dữ liệu demo vẫn giữ)
set -euo pipefail
cd "$(dirname "$0")/.."

env_file=deploy/.env.demo
# Lần đầu: tự sinh khóa và mật khẩu database, không cần điền tay
if [ ! -f "$env_file" ]; then
  umask 077
  cat > "$env_file" <<ENV
APP_KEY=base64:$(openssl rand -base64 32)
DB_PASSWORD=$(openssl rand -hex 24)
DB_ROOT_PASSWORD=$(openssl rand -hex 24)
ALLOW_REGISTRATION=false
ENV
fi

# Hai biến này được gán lại bên dưới; compose yêu cầu phải có giá trị
export SITE_ADDRESS=":80" APP_URL="${APP_URL:-http://localhost:8080}"
dc() { docker compose -p toeic-demo -f docker-compose.prod.yml -f docker-compose.demo.yml --env-file "$env_file" "$@"; }

case "${1:-start}" in
  stop) dc down; echo "Đã tắt demo."; exit 0 ;;
  accounts) dc exec app php artisan app:demo-accounts; exit 0 ;;
  password)
    read -rp "Email tài khoản: " email
    dc exec app php artisan app:set-password "$email"
    exit 0 ;;
  admin)
    read -rp "Email quản trị: " email
    dc exec app php artisan app:create-admin "$email"
    exit 0 ;;
  start) ;;
  *) echo "Dùng: $0 [start|accounts|password|admin|stop]" >&2; exit 1 ;;
esac

echo "Đang build (lần đầu mất vài phút)..."
dc build app web

# Bật tunnel trước để biết link, vì app cần link đó để tạo đường dẫn audio và ảnh
dc up -d --no-deps --force-recreate tunnel
url=""
for _ in $(seq 60); do
  url=$(dc logs tunnel 2>&1 | grep -oE 'https://[a-z0-9]+(-[a-z0-9]+)+\.trycloudflare\.com' | tail -1 || true)
  [ -n "$url" ] && break
  sleep 2
done
if [ -z "$url" ]; then
  echo "Không lấy được link từ Cloudflare. Xem lỗi bên dưới:" >&2
  dc logs --tail 20 tunnel >&2
  exit 1
fi

export APP_URL="$url"
dc up -d mysql app web

echo "Đang chờ app khởi động..."
for _ in $(seq 60); do
  curl -sf http://127.0.0.1:8080/api/topics >/dev/null && break
  sleep 2
done
curl -sf http://127.0.0.1:8080/api/topics >/dev/null || { echo "App chưa chạy được:" >&2; dc logs app >&2; exit 1; }

# Database demo còn trống thì nạp dữ liệu mẫu
if curl -sf 'http://127.0.0.1:8080/api/questions?per_page=1' | grep -q '"total":0'; then
  dc exec -T app php artisan db:seed --force
fi

echo
echo "Link demo: $url"
echo "(link mới có thể cần khoảng 1 phút mới vào được; tắt bằng: $0 stop)"
