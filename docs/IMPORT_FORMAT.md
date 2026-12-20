# Nhập đề thi từ file

```bash
cd backend
php artisan toeic:import database/private-data/ten-de --dry-run   # chỉ kiểm tra lỗi
php artisan toeic:import database/private-data/ten-de             # nhập vào database
```

- Chạy lại nhiều lần an toàn: câu đã có thì **cập nhật**, không tạo trùng. Câu bị xóa khỏi file thì bị xóa khỏi database.
- Có lỗi thì **không ghi gì** và liệt kê từng lỗi, ví dụ `Câu 12: answer phải là một trong A, B, C, D.`
- File audio/ảnh được copy vào `storage/app/public/tests/<slug>/`. Nhớ chạy `php artisan storage:link` một lần.
- Ví dụ đầy đủ 7 Part: `backend/database/data/example-test/test.json`.

## Cấu trúc thư mục
```
ten-de/
├── test.json
├── audio/      q1.mp3, q32-34.mp3, ...
└── images/     q1.jpg, chart-62.png, ...
```

## test.json
```jsonc
{
  "slug": "ets-2024-test1",          // dùng trong URL, chỉ chữ, số, gạch ngang
  "title": "ETS 2024 – Test 1",
  "description": "...",               // không bắt buộc
  "duration_minutes": 120,
  "expected_questions": 200,          // không bắt buộc: báo lỗi nếu số câu khác
  "is_published": true,               // không bắt buộc, mặc định true
  "items": [ /* câu lẻ hoặc nhóm câu, theo đúng thứ tự trong đề */ ]
}
```
Số câu được **đánh tự động theo thứ tự** trong `items` (1, 2, 3...).

### Câu lẻ (Part 1, 2, 5)
```jsonc
{
  "part": 5,
  "stem": "____ the heavy rain, the concert was held as scheduled.",  // dùng ____ cho chỗ trống
  "choices": { "A": "Although", "B": "Despite", "C": "Because", "D": "Unless" },
  "answer": "B",
  // các trường dưới đây không bắt buộc
  "category": "Giới từ & liên từ",
  "level": 550,
  "translation": "...", "explanation": "...", "tip": "...", "vocabulary": "..."
}
```
- **Part 1**: cần `image` và `audio`. **Part 2**: cần `audio`.
- Part 1, 2 có thể bỏ `choices` (đáp án chỉ có trong audio): tự tạo A–D (Part 1) hoặc A–C (Part 2).
- `transcript`: lời thoại, chỉ hiện khi **xem lại bài**.

```jsonc
{ "part": 2, "audio": "audio/q7.mp3", "answer": "A",
  "transcript": "W: Where is the meeting?\nM: (A) In Room 5.\nM: (B) At noon.\nM: (C) Yes, it was." }
```

### Nhóm câu (Part 3, 4, 6, 7)
```jsonc
{
  "group": {
    "part": 3,
    "audio": "audio/q32-34.mp3",     // Part 3, 4: bắt buộc
    "image": "images/chart-62.png",  // biểu đồ, bảng (nếu có)
    "passage": "...",                // Part 6, 7: đoạn văn. Nhiều đoạn (Part 7 đoạn kép): ngăn bởi dòng ---
    "transcript": "W: ...\nM: ...",  // Part 3, 4: chỉ hiện khi xem lại bài
    "translation": "..."
  },
  "questions": [
    { "stem": "What are the speakers discussing?", "choices": { "A": "...", "B": "...", "C": "...", "D": "..." }, "answer": "A" },
    { "stem": "...", "choices": { ... }, "answer": "C" }
  ]
}
```
- Câu trong nhóm tự lấy `part` của nhóm.
- Part 6: đánh dấu chỗ trống trong đoạn văn bằng số câu, ví dụ `___(131)___`, và `stem` là `"Câu (131)"`.

## Đề Full 200 câu
| Part | Số câu | Dạng |
|---|---|---|
| 1 | 6 | câu lẻ, ảnh + audio |
| 2 | 25 | câu lẻ, audio, 3 lựa chọn |
| 3 | 39 | 13 nhóm × 3 câu |
| 4 | 30 | 10 nhóm × 3 câu |
| 5 | 30 | câu lẻ |
| 6 | 16 | 4 nhóm × 4 câu |
| 7 | 54 | nhóm 2–5 câu (đoạn đơn, đoạn kép, đoạn ba) |

Đặt `"duration_minutes": 120` và `"expected_questions": 200`. Khi làm bài, điểm Listening (Part 1–4) và Reading (Part 5–7) được quy đổi riêng, cộng lại thành tổng 10–990.

## Tạo audio bằng giọng đọc máy (cho đề tự soạn)
Nếu đề không có file nghe, viết `transcript` (mỗi dòng bắt đầu bằng `N:` người dẫn, `W:` nữ, `M:` nam; hội thoại 3 người dùng thêm `M2:` hoặc `W2:` cho người thứ hai cùng giới) và khai báo `audio`, rồi chạy:
```bash
sudo apt install espeak-ng ffmpeg
python3 scripts/generate_audio.py backend/database/private-data/ten-de
```
Script tạo các file mp3 còn thiếu. Giọng máy chưa tự nhiên như đề thật, nhưng đủ để luyện tập.

## Chuyển đề từ sách sang test.json
1. PDF có chữ: copy nội dung. Sách giấy hoặc PDF scan: dùng OCR (ví dụ Google Lens, hoặc `tesseract`).
2. Soạn câu hỏi và đáp án vào test.json theo mẫu. Có thể nhờ Claude chuyển phần chữ đã OCR sang JSON.
3. Đổi tên file audio theo số câu, bỏ vào `audio/`.
4. Chạy `--dry-run`, sửa hết lỗi, rồi nhập thật.

## Nhập đề từ TOEICMaster
Xem `scripts/toeicmaster/README.md`: tải dữ liệu và audio bằng trình duyệt đã đăng nhập, rồi `convert.py` + `import_all.sh` để nhập 46 đề full.
