# API

Gốc: `http://localhost:8010/api` (Docker) hoặc `http://localhost:8000/api`. Gửi header `Accept: application/json`.
🔒 cần header `Authorization: Bearer <token>`. 👑 cần quyền admin. Xem danh sách đầy đủ lúc nào cũng đúng bằng `php artisan route:list --path=api`.

Lỗi validate trả **422**: `{ "message": "...", "errors": { "field": ["..."] } }`. Sai quyền trả 403, dữ liệu của người khác trả 404.

Câu hỏi thuộc nhóm (Part 3, 4, 6, 7) có thêm `group: {id, part, passage, audio_url, image_url}`; khi xem lại bài có thêm `transcript`, `translation`.

## Xác thực và hồ sơ
| Method | Đường dẫn | Mô tả |
|---|---|---|
| POST | `/register` | `{name, email, password, password_confirmation}` → `{user, token}` |
| POST | `/login` | `{email, password}` → `{user, token}`. Tài khoản bị khóa trả 422 |
| GET 🔒 | `/me` | Người đang đăng nhập |
| PUT 🔒 | `/me` | `{name, target_score, daily_minutes, exam_date}` |
| POST 🔒 | `/logout` | Thu hồi token hiện tại |

## Câu hỏi và luyện tập
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/questions` | Ngân hàng câu, **kèm đáp án và lời giải**. Lọc: `part`, `category`, `level`, `search`, `has_tip`, `random`, `per_page` |
| GET | `/questions/categories`, `/questions/{id}` | Các dạng câu; một câu kèm lời giải |
| GET | `/practice/daily` | 5 câu Part 5 ngẫu nhiên, không có đáp án |
| GET | `/practice/part/{part}` | Một lượt luyện, không đáp án. Lọc: `category`, `size`, `test` |
| POST | `/practice/check` | `{question_id, selected}` → `{correct, question}`. Có token thì lưu lại |
| GET | `/practice/dictation/{id}`, `/practice/dictation/group/{id}` | Lời thoại để chép chính tả, không kèm đáp án |
| POST 🔒 | `/questions/{id}/report` | Báo lỗi `{reason: answer\|media\|text\|other, note}` |

## Đề thi và làm bài
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/tests` | Đề đang công khai. Có token kèm `best_score`, `attempts_count`, `in_progress` |
| GET | `/tests/{slug}` | Chi tiết đề, số câu theo Part |
| POST 🔒 | `/tests/{slug}/attempts` | `{section: full\|lc\|rc\|mini}`. Bắt đầu (201) hoặc làm tiếp (200): `attempt`, `questions` (không đáp án), `server_time` |
| POST 🔒 | `/attempts/{id}/submit` | `{answers: {"<question_id>": "A"}}`. Nộp lần 2 trả 409 |
| GET 🔒 | `/attempts`, `/attempts/{id}` | Lịch sử; xem lại kèm đáp án (chỉ khi đã nộp) |
| GET | `/score/target?score=650` | Số câu cần đúng cho một điểm mục tiêu |
| GET | `/score/accuracy` | Độ sát của điểm dự đoán |
| GET/POST/DELETE 🔒 | `/me/actual-scores` | Điểm thi thật `{exam_date, total_score, listening_score, reading_score}` |

## Từ vựng và tra từ
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/topics`, `/topics/{slug}/words` | Chủ đề; từ của chủ đề (`band`, `status`) |
| GET | `/words`, `/words/random`, `/words/session` | Tìm từ; từ ngẫu nhiên; phiên ôn hôm nay |
| POST | `/words/lookup` | `{words: []}` → nghĩa của các từ có trong kho |
| PUT/DELETE 🔒 | `/words/{id}/progress` | `{status: learning\|known}` |
| POST 🔒 | `/words/{id}/review` | `{remembered}` → xếp hộp Leitner |
| GET | `/dictionary?word=` | Tra từ điển Anh–Việt |
| POST 🔒 | `/dictionary/save` | Lưu từ vừa tra vào Flashcards |

## Luyện viết
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/writing/tasks`, `/writing/tasks/{slug}`, `/writing/translations` | Đề viết và câu dịch |
| POST | `/writing/tasks/{slug}/check`, `/writing/translations/{id}/check` | Kiểm tra tự động |
| POST 🔒 | `/writing/tasks/{slug}/submissions` | `{answers, duration_seconds}` |
| GET 🔒 | `/writing/submissions`, `/writing/submissions/{id}` | Lịch sử bài viết |
| POST 🔒 | `/writing/submissions/{id}/grade` | AI chấm (cần `ANTHROPIC_API_KEY`), tối đa 10 lần/phút |

## Tiến độ cá nhân 🔒
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/me/stats` | Thống kê và điểm dự đoán |
| GET/PUT | `/me/study-plan`; POST `/me/study-plan/reset` | Lộ trình học |
| GET | `/me/mistakes`; POST `…/{question}/review` `{selected}`; PUT `…/{question}` `{mastered}` | Sổ tay câu sai |
| GET | `/me/bookmarks`; PUT `…/{question}` `{saved}` | Câu đánh dấu |
| GET | `/me/tips`; PUT `…/{question}` `{saved, result}` | Mẹo thi đã lưu |

## Quản trị 👑 (tiền tố `/admin`)
| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/overview` | Số liệu trang Tổng quan |
| CRUD | `/questions` | Câu hỏi (multipart nếu có `audio`, `image`; sửa: POST kèm `_method=PUT`) |
| GET/PUT | `/groups/{id}` | Đoạn văn, lời thoại, audio dùng chung của nhóm câu |
| GET | `/question-bank?search=&part=` | Tìm câu để đưa vào đề, trả theo khối nhóm |
| CRUD | `/tests` | Đề `{slug, title, description, duration_minutes, is_published, question_ids[]}` |
| POST/PUT/DELETE | `/topics`; POST `/topics/{id}/import` (file CSV) | Chủ đề từ vựng |
| GET/POST/PUT/DELETE | `/words` | Từ vựng |
| GET | `/quality`; PUT `/reports/{id}/resolve` | Báo lỗi và câu đáng ngờ |
| GET | `/users`, `/users/{id}` | Người dùng và tiến độ |
| PUT | `/users/{id}/lock` `{locked}`; POST `/users/{id}/reset-password` | Khóa, mật khẩu tạm (không áp dụng cho admin) |

Thử nhanh bằng curl:
```bash
TOKEN=$(curl -s -X POST localhost:8010/api/login -H 'Accept: application/json' \
  -d email=student@example.com -d password=password | php -r 'echo json_decode(stream_get_contents(STDIN))->token;')
curl -s localhost:8010/api/me -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'
```
