# API

Gốc: `http://localhost:8000/api`. Gửi header `Accept: application/json`.
Route có 🔒 cần header `Authorization: Bearer <token>`. Route có 👑 cần quyền admin.

Câu hỏi thuộc nhóm (Part 3, 4, 6, 7) có thêm trường `group: {id, part, passage, audio_url, image_url}`. Khi xem lại bài, `group` và câu hỏi có thêm `transcript`, `translation`.

Lỗi validate trả **422**: `{ "message": "...", "errors": { "field": ["..."] } }`.

## Xác thực
| Method | Đường dẫn | Mô tả |
|---|---|---|
| POST | `/register` | `{name, email, password, password_confirmation}` → `{user, token}` |
| POST | `/login` | `{email, password}` → `{user, token}` |
| GET 🔒 | `/me` | Thông tin người đang đăng nhập |
| POST 🔒 | `/logout` | Thu hồi token hiện tại |

## Câu hỏi và luyện tập
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/questions` | Ngân hàng câu (có lời giải). Lọc: `part`, `category`, `level`, `search`, `page`, `per_page` |
| GET | `/questions/categories` | Các dạng câu và số lượng |
| GET | `/questions/{id}` | Một câu kèm lời giải |
| GET | `/practice/daily` | 5 câu Part 5 ngẫu nhiên, **không** có đáp án |
| POST | `/practice/check` | `{question_id, selected}` → `{correct, question}` |

## Đề thi và làm bài
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/tests` | Danh sách đề. Có token thì kèm `best_score`, `attempts_count` |
| GET | `/tests/{slug}` | Chi tiết đề, số câu theo từng Part |
| POST 🔒 | `/tests/{slug}/attempts` | Bắt đầu (201) hoặc làm tiếp lượt chưa nộp (200). Trả `attempt`, `questions` (không đáp án), `server_time` |
| POST 🔒 | `/attempts/{id}/submit` | `{answers: {"<question_id>": "A"\|...\|null}}` → kết quả. Nộp lần 2 trả 409 |
| GET 🔒 | `/attempts` | Lịch sử các lượt đã nộp (phân trang) |
| GET 🔒 | `/attempts/{id}` | Xem lại: `attempt` + `questions` kèm đáp án, lời giải, `selected` |

## Từ vựng
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/topics` | Các chủ đề. Có token thì kèm `known_count` |
| GET | `/topics/{slug}/words` | Từ của chủ đề. Có token thì kèm `status`. Lọc: `band`, `status=new\|learning\|known` |
| PUT 🔒 | `/words/{id}/progress` | `{status: "learning"\|"known"}` |
| DELETE 🔒 | `/words/{id}/progress` | Xóa trạng thái học |

## Thống kê
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET 🔒 | `/me/stats` | Số lượt, tỉ lệ đúng, theo dạng câu, 10 lượt gần nhất, số từ đã thuộc |

## Quản trị 👑
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET/POST | `/admin/questions` | Danh sách / tạo câu hỏi (multipart nếu có file `audio`, `image`) |
| GET/PUT/DELETE | `/admin/questions/{id}` | Xem / sửa / xóa. Sửa có file: gửi POST kèm `_method=PUT` |
| GET/POST | `/admin/tests` | Danh sách / tạo đề `{slug, title, description, duration_minutes, is_published, question_ids[]}` |
| GET/PUT/DELETE | `/admin/tests/{id}` | Xem (kèm `question_ids`) / sửa / xóa |

Thử nhanh bằng curl:
```bash
TOKEN=$(curl -s -X POST localhost:8000/api/login -H 'Accept: application/json' \
  -d email=student@example.com -d password=password | php -r 'echo json_decode(stream_get_contents(STDIN))->token;')
curl -s localhost:8000/api/me -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'
```
