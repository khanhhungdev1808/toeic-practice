# Database

```
users ─┬─< attempts >── tests ──< question_test >── questions ──< choices
       │       └──< attempt_answers >───────────────────┤  └──> question_groups
       ├──< practice_answers, mistake_reviews, user_tips, question_reports >── questions
       ├──< user_words >── words >── topics
       ├──< writing_submissions >── writing_tasks
       ├──< study_plans ──< study_plan_days
       └──< actual_scores
dictionary_entries, writing_translations: đứng riêng
```
(`A ──< B`: một A có nhiều B)

| Bảng | Ý nghĩa | Cột chính |
|---|---|---|
| users | Người dùng | name, email, password (hash), role (`user`/`admin`), target_score, daily_minutes, exam_date, locked_at |
| personal_access_tokens | Token Sanctum | tokenable_id, token (hash) |
| **Câu hỏi và đề** | | |
| questions | Câu hỏi | question_group_id, code, part (1-7), category, level, passage, transcript, audio_path, image_path, stem, answer, translation, explanation, tip, vocabulary |
| question_groups | Phần dùng chung của Part 3, 4, 6, 7 | code, part, passage, transcript, translation, audio_path, image_path |
| choices | Lựa chọn A-D | question_id, label, text |
| tests | Đề thi | slug, title, description, duration_minutes, is_published |
| question_test | Câu thuộc đề | test_id, question_id, position |
| **Làm bài và tiến độ** | | |
| attempts | Một lượt làm đề | user_id, test_id, section, started_at, deadline_at, submitted_at, total_questions, correct_count, answered_count, điểm |
| attempt_answers | Câu trả lời trong lượt | attempt_id, question_id, selected (null = bỏ trống), is_correct |
| practice_answers | Câu làm khi luyện tập | user_id, question_id, selected, is_correct |
| mistake_reviews | Sổ tay câu sai (hộp Leitner) và câu đánh dấu | user_id, question_id, box, wrong_count, next_review_at, mastered_at, bookmarked_at |
| user_tips | Mẹo đã lưu | user_id, question_id, saved, result |
| actual_scores | Điểm thi thật | user_id, exam_date, total_score, predicted_score |
| study_plans, study_plan_days | Lộ trình và nhiệm vụ từng ngày | start_date, days_per_week, priority_parts; date, tasks |
| question_reports | Báo lỗi câu hỏi | user_id, question_id, reason, note, resolved_at |
| **Từ vựng và viết** | | |
| topics, words | Chủ đề và từ | slug, name; word, ipa, pos, meaning, band, example |
| user_words | Tiến độ học từ | status, box, review_count, last_reviewed_at, next_review_at |
| dictionary_entries | Từ điển Anh–Việt | word, ipa, senses (JSON) |
| writing_tasks, writing_translations | Đề viết, câu dịch | slug, level, content, sample |
| writing_submissions | Bài đã viết | user_id, writing_task_id, answers, checks, ai_score, ai_feedback |

## Vì sao thiết kế như vậy
- **choices tách bảng riêng** thay vì cột JSON: dễ ràng buộc (mỗi câu không trùng nhãn A-D), đúng chuẩn hóa. Đổi lại phải `with('choices')` khi truy vấn.
- **question_test có `position`**: cùng một câu có thể nằm trong nhiều đề, ở vị trí khác nhau.
- **attempts lưu sẵn điểm** (denormalize): trang lịch sử và thống kê không phải tính lại từ attempt_answers mỗi lần.
- **deadline_at lưu ở server**: người dùng không gian lận được bằng cách sửa đồng hồ máy.
- **attempt_answers.is_correct lưu sẵn**: thống kê theo dạng câu chỉ cần `SUM(is_correct)`.
- **question_groups tách riêng**: một đoạn hội thoại Part 3 có 3 câu hỏi. Lưu đoạn văn/audio một lần ở nhóm, các câu trỏ tới nhóm qua `question_group_id`, thay vì lặp lại đoạn văn ở từng câu.
- **transcript tách khỏi passage**: passage (đoạn văn Part 6, 7) được hiện lúc làm bài, còn transcript (lời thoại phần nghe) chỉ được trả về khi xem lại bài. Tách hai cột để API không vô tình lộ lời thoại.
