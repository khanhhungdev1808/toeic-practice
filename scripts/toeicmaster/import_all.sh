#!/bin/bash
# Nhập tất cả đề đã chuyển đổi trong backend/database/private-data/toeicmaster/ vào database.
# Chạy từ bất kỳ đâu: bash scripts/toeicmaster/import_all.sh
# Nếu container "api" của docker compose đang chạy thì dùng nó, không thì dùng php trên máy.
set -e
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$ROOT"

if docker compose ps --status running --services 2>/dev/null | grep -qx api; then
  ARTISAN=(docker compose exec -T api php artisan)
  echo "Dùng container api (Docker)"
else
  ARTISAN=(php backend/artisan)
  echo "Dùng php trên máy"
fi

ok=0; fail=0
for d in backend/database/private-data/toeicmaster/tm-test*/; do
  rel="${d#backend/}"                       # đường dẫn tính từ thư mục backend (/app trong container)
  [ "${ARTISAN[0]}" = php ] && rel="$d"
  if "${ARTISAN[@]}" toeic:import "$rel" > /tmp/toeic-import.log 2>&1; then
    ok=$((ok+1)); echo "✓ $d"
  else
    fail=$((fail+1)); echo "✗ $d"; tail -5 /tmp/toeic-import.log
  fi
done
echo "Xong: $ok đề nhập thành công, $fail đề lỗi."
