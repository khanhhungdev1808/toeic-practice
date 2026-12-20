#!/bin/bash
# Nhập tất cả đề đã chuyển đổi trong backend/database/private-data/toeicmaster/ vào database.
# Chạy từ thư mục gốc repo: bash scripts/toeicmaster/import_all.sh
set -e
cd "$(dirname "$0")/../../backend"
ok=0; fail=0
for d in database/private-data/toeicmaster/tm-test*/; do
  if php artisan toeic:import "$d" > /tmp/toeic-import.log 2>&1; then
    ok=$((ok+1)); echo "✓ $d"
  else
    fail=$((fail+1)); echo "✗ $d"; tail -5 /tmp/toeic-import.log
  fi
done
echo "Xong: $ok đề nhập thành công, $fail đề lỗi."
