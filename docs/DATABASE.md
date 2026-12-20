# Database

```
users ─┬─< attempts >── tests ──< question_test >── questions ──< choices
       │       │                                        │  │
       │       └──< attempt_answers >───────────────────┘  └──> question_groups
       └──< user_words >── words >── topics
```
(`A ──< B`: một A có nhiều B)

| Bảng | Ý nghĩa | Cột chính |
|---|---|---|
| users | Người dùng | name, email, password (hash), role (`user`/`admin`) |
| personal_access_tokens | Token Sanctum | tokenable_id, token (hash) |
| topics | Chủ đề từ vựng | slug, name, name_en, sort_order |
| words | Từ vựng | topic_id, word, ipa, pos, meaning, band, example |
| user_words | Tiến độ học từ (bảng trung gian users–words) | user_id, word_id, status (`learning`/`known`), review_count, last_reviewed_at |
| questions | Câu hỏi | question_group_id (null nếu câu lẻ), code, part (1-7), category, level, passage, transcript, audio_path, image_path, stem, answer, translation, explanation, tip, vocabulary |
| question_groups | Nhóm câu dùng chung đoạn hội thoại / đoạn văn (Part 3, 4, 6, 7) | code, part, passage, transcript, translation, audio_path, image_path |
| choices | Lựa chọn A-D của câu | question_id, label, text |
| tests | Đề thi | slug, title, description, duration_minutes, is_published |
| question_test | Câu thuộc đề (trung gian tests–questions) | test_id, question_id, position |
| attempts | Một lượt làm đề | user_id, test_id, started_at, deadline_at, submitted_at, total_questions, correct_count, listening/reading_correct, listening/reading/total_score |
| attempt_answers | Câu trả lời trong một lượt | attempt_id, question_id, selected (null = bỏ trống), is_correct |

## Vì sao thiết kế như vậy
- **choices tách bảng riêng** thay vì cột JSON: dễ ràng buộc (mỗi câu không trùng nhãn A-D), đúng chuẩn hóa. Đổi lại phải `with('choices')` khi truy vấn.
- **question_test có `position`**: cùng một câu có thể nằm trong nhiều đề, ở vị trí khác nhau.
- **attempts lưu sẵn điểm** (denormalize): trang lịch sử và thống kê không phải tính lại từ attempt_answers mỗi lần.
- **deadline_at lưu ở server**: người dùng không gian lận được bằng cách sửa đồng hồ máy.
- **attempt_answers.is_correct lưu sẵn**: thống kê theo dạng câu chỉ cần `SUM(is_correct)`.
- **question_groups tách riêng**: một đoạn hội thoại Part 3 có 3 câu hỏi. Lưu đoạn văn/audio một lần ở nhóm, các câu trỏ tới nhóm qua `question_group_id`, thay vì lặp lại đoạn văn ở từng câu.
- **transcript tách khỏi passage**: passage (đoạn văn Part 6, 7) được hiện lúc làm bài, còn transcript (lời thoại phần nghe) chỉ được trả về khi xem lại bài. Tách hai cột để API không vô tình lộ lời thoại.
