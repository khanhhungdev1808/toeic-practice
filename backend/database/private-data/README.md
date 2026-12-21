# private-data

Để đề lấy từ sách hoặc nguồn có bản quyền ở đây, mỗi đề một thư mục:

```
private-data/
└── ets-2024-test1/
    ├── test.json
    ├── audio/
    └── images/
```

Mọi thứ trong thư mục này (trừ file README này) đều bị `.gitignore` bỏ qua, nên **không bị đẩy lên GitHub**.

Nhập đề: `php artisan toeic:import database/private-data/ets-2024-test1`
Định dạng file: xem `docs/IMPORT_FORMAT.md`.

## Đề Luyện viết

```
private-data/writing/
├── writing.json     # đề viết câu theo tranh, email, bài luận (kèm bài mẫu)
├── translate.json   # câu dịch Việt → Anh (A2, B1, B2)
└── images/          # tranh picture-01.jpg ... picture-10.jpg
```

Nhập: `php artisan toeic:import-writing` (chạy lại bao nhiêu lần cũng được, đề trùng `id` sẽ được cập nhật).
Tranh được chép sang disk public nên cần `php artisan storage:link` một lần.
