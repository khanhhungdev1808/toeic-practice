# Nhập đề từ TOEICMaster

Bộ công cụ lấy 46 đề full 200 câu của toeicmaster.com.vn (đã được chủ trang đồng ý) vào app để **học cá nhân**.
Dữ liệu tải về chỉ để trong `backend/database/private-data/` (đã gitignore). **Không commit, không chia sẻ.**

Đề, audio và file JSON của trang cần đăng nhập. Vì vậy hai bước đầu chạy **trên trình duyệt đã đăng nhập** của bạn, không ai cần biết mật khẩu. Ảnh thì công khai, `convert.py` tự tải được.

## Bước 1: Tải dữ liệu đề (câu hỏi, đáp án, giải thích)
1. Đăng nhập toeicmaster.com.vn trên Chrome hoặc Cốc Cốc.
2. F12 > **Console**. Lần đầu dán code, trình duyệt bắt gõ `allow pasting` rồi Enter.
3. Dán nội dung `download_data.js`, Enter, đợi 3–5 phút. Trình duyệt tải về `toeicmaster-all.json` (khoảng 13 MB).

## Bước 2: Tải audio
1. Vẫn ở Console, dán `download_audio.js`, Enter.
2. Khi trình duyệt hỏi "tải nhiều tệp", bấm **Cho phép**.
3. Mỗi đề tải về một file `testN-audio.tar` (54 file mp3). 46 đề mất khoảng 15–20 phút.
   Muốn tải thử vài đề trước: sửa dòng `TESTS` thành `[1, 2]`.

## Bước 3: Đặt file vào repo
```bash
cd toeic-practice
RAW=backend/database/private-data/toeicmaster-raw
mkdir -p $RAW
cp ~/Downloads/toeicmaster-all.json $RAW/
for f in ~/Downloads/test*-audio.tar; do tar -xf "$f" -C $RAW; done   # -> $RAW/test12/audio_p1_q01.mp3 ...
```
Dùng WSL thì thư mục Downloads của Windows là `/mnt/c/Users/<tên-bạn>/Downloads`.

## Bước 4: Chuyển đổi và nhập
```bash
python3 scripts/toeicmaster/convert.py $RAW/toeicmaster-all.json $RAW \
        backend/database/private-data/toeicmaster --download-images
bash scripts/toeicmaster/import_all.sh
```
- `convert.py` tạo `private-data/toeicmaster/tm-testN/` (test.json + images + audio) cho từng đề. Ảnh còn thiếu thì tự tải, nghỉ 0,5 giây giữa mỗi file. Nếu thiếu file audio, script báo đề nào thiếu.
- Chỉ chuyển vài đề: thêm `--only test1,test2`.
- `import_all.sh` gọi `php artisan toeic:import` cho từng thư mục. Nếu đang chạy bằng Docker (`docker compose up -d`), script tự chạy lệnh trong container `api`. Chạy lại không tạo trùng.
- Chạy không dùng Docker thì nhớ `php artisan storage:link` một lần (bản Docker tự làm).

## Dữ liệu được chuyển thế nào
| TOEICMaster | App |
|---|---|
| `explanation` HTML, các đoạn "Dịch nghĩa", "Mẹo giải nhanh", "Từ vựng ăn điểm" | `translation`, `tip`, `vocabulary` |
| Các đoạn còn lại ("Phân tích", "Bẫy", "Dẫn chứng"...) | `explanation` |
| Part 1, 2: `options` chỉ là "(A)"... | bỏ, để importer tự tạo A–D / A–C |
| Part 2: `questionText` | không hiện khi làm bài (giống đề thật), vẫn có trong transcript |
| Part 3, 4: `context` + `transcript` | `group.transcript` (chỉ hiện khi xem lại) |
| Part 6: `(131) ___` | `___(131)___`, câu hỏi `Câu (131)` |
| Part 7: nhiều `passages` | nối bằng dòng `---` (đoạn kép, đoạn ba) |
| `subCategory` / `questionType` | `category` (thống kê theo dạng câu) |
