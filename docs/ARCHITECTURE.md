# Kiến trúc và các luồng chính

## Tổng quan
```
Trình duyệt (Vue SPA, :5173)  ──HTTP + JSON──►  Laravel API (:8000)  ──►  MySQL
        │  Authorization: Bearer <token>              │
        └─ token lưu trong localStorage               └─ Sanctum kiểm tra token
```
Frontend và backend là **hai ứng dụng độc lập**, chỉ nói chuyện qua API. Vì chạy khác cổng (5173 và 8000), trình duyệt coi đây là hai "origin" khác nhau, nên backend phải bật **CORS** (`backend/config/cors.php`) thì frontend mới gọi được.

## Một request đi qua những đâu (backend)
Ví dụ `POST /api/attempts/5/submit`:
1. `routes/api.php`: khớp route, chạy middleware `auth:sanctum` (đọc token, tìm user).
2. **Route model binding**: `{attempt}` trong URL được Laravel tự đổi thành model `Attempt` id 5 (không có thì trả 404).
3. `SubmitAttemptRequest`: validate dữ liệu. Sai thì tự trả 422.
4. `AttemptController@submit`: kiểm tra quyền sở hữu, chấm điểm trong một **transaction**, gọi `ScoreService` để quy đổi điểm.
5. `AttemptResource`: định dạng JSON trả về.

## Luồng đăng nhập
1. Vue gửi `POST /login` với email, mật khẩu.
2. Laravel kiểm tra (`Hash::check`), tạo token: `$user->createToken('web')`. Token gốc chỉ trả về **một lần**; DB chỉ lưu bản hash.
3. Vue lưu token vào `localStorage` (`stores/auth.ts`).
4. Mọi request sau, interceptor trong `api/client.ts` tự gắn `Authorization: Bearer <token>`.
5. Nếu API trả **401** (token sai hoặc đã thu hồi), interceptor xóa token và chuyển về trang đăng nhập.
6. Mở lại app: `router.beforeEach` gọi `fetchMe()` một lần để biết token còn dùng được không.

> Đánh đổi: lưu token ở localStorage đơn giản, nhưng nếu trang bị XSS thì token có thể bị đọc. Cách an toàn hơn là cookie HttpOnly (Sanctum SPA mode). Đây là câu hỏi phỏng vấn hay gặp.

## Luồng làm bài
1. `POST /tests/{slug}/attempts`: server tạo lượt mới với `deadline_at = now + duration`. Nếu đang có lượt chưa nộp và còn giờ thì trả lại lượt đó (tải lại trang không bị tính lượt mới).
2. Câu hỏi trả về qua `QuestionResource` **không có đáp án**.
3. Vue tính giờ còn lại theo `deadline_at` và `server_time` (bù chênh lệch đồng hồ máy). Đáp án lưu tạm vào localStorage theo id lượt.
4. Nộp bài (bấm nút hoặc hết giờ): `POST /attempts/{id}/submit`. Server chấm theo đáp án trong DB, lưu `attempt_answers`, tính điểm.
5. Trang kết quả gọi `GET /attempts/{id}`, lúc này mới có đáp án và lời giải.

## Frontend
| Thư mục | Vai trò |
|---|---|
| `src/api` | axios instance (`client.ts`) và kiểu dữ liệu (`types.ts`) |
| `src/stores` | Pinia store: trạng thái dùng chung (đăng nhập) |
| `src/router` | Khai báo trang, chặn trang theo `meta.auth` / `meta.admin` |
| `src/views` | Mỗi file là một trang |
| `src/components` | Thành phần dùng lại: ChoiceList, StemText, ExplanationBox... |
| `src/composables` | Logic dùng lại: `useAsync` (loading + lỗi) |

Các trang được **lazy load** (`() => import(...)`): mỗi trang là một file JS riêng, chỉ tải khi mở trang đó.
