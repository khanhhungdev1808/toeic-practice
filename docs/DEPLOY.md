# Deploy lên server

> **Trước khi đưa lên mạng:** repo đang chứa CSS, hình và một phần câu hỏi, từ vựng lấy từ toeicmaster.com.vn.
> Đưa các nội dung đó lên mạng công khai cần được chủ trang cho phép.

## Demo miễn phí bằng Cloudflare Tunnel (không cần VPS, tên miền, thẻ)
App chạy trên máy bạn (cần Docker), Cloudflare cấp một link tạm `https://....trycloudflare.com`.
```bash
./scripts/demo.sh          # bật, in ra link
./scripts/demo.sh accounts # tạo 1 admin và 2 học viên, in mật khẩu ra màn hình
./scripts/demo.sh password # đổi mật khẩu một tài khoản
./scripts/demo.sh stop     # tắt ngay khi demo xong
```
- Máy tắt hoặc ngủ là link chết. Mỗi lần bật lại được link khác.
- Database demo **tách riêng** với database ở máy dev, chỉ có dữ liệu mẫu.
- Đăng ký tắt sẵn; muốn mở thì sửa `ALLOW_REGISTRATION=true` trong `deploy/.env.demo` rồi bật lại.
- Cloudflare chỉ dành Quick Tunnel cho việc thử, không phải chạy thật.

## Deploy lên VPS
Cần: một VPS Linux (2GB RAM trở lên) đã cài Docker, và một tên miền trỏ (bản ghi A) về IP của server. Mở cổng 80, 443.

## Lần đầu
```bash
git clone <repo> toeic-practice && cd toeic-practice
cp deploy/.env.prod.example deploy/.env.prod
nano deploy/.env.prod                  # điền tên miền, APP_KEY, mật khẩu database
alias dc='docker compose -f docker-compose.prod.yml --env-file deploy/.env.prod'
dc up -d --build
dc exec app php artisan app:create-admin ban@tenmien.com   # tạo admin, mật khẩu gõ ẩn
dc exec app php artisan db:seed --force                    # tùy chọn: dữ liệu mẫu (không tạo tài khoản mẫu)
dc exec app php artisan dictionary:import                  # từ điển cho tính năng nhấp đúp
```

## Cập nhật
```bash
git pull && dc up -d --build
```

## Sao lưu
```bash
dc exec -T mysql sh -c 'exec mysqldump -utoeic -p"$MYSQL_PASSWORD" --no-tablespaces toeic' > backup.sql
dc cp app:/app/storage/app/public ./backup-storage
```

## Đã có
- HTTPS tự động, header bảo mật, MySQL không mở ra ngoài.
- `APP_DEBUG=false`, không có tài khoản mẫu, đăng ký tắt mặc định.
- CORS chỉ cho tên miền của app, token hết hạn sau 30 ngày.
- Giới hạn tần suất API và đăng nhập; giới hạn lượt AI chấm mỗi ngày.

## Còn hạn chế
- Ngân hàng câu hỏi và chấm luyện tập trả đáp án công khai, đó là tính năng luyện tập. Người thi thử có thể tra được đáp án.
- Chưa có quên mật khẩu qua email, chưa có Content-Security-Policy, chưa sao lưu tự động.
