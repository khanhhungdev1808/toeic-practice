<?php

namespace App\Services;

use App\Models\MistakeReview;
use App\Models\Question;
use App\Models\User;

/**
 * Câu sai ôn theo hộp Leitner, dùng chung khoảng cách ngày với từ vựng (LeitnerService::INTERVALS).
 * - Làm sai trong bài thi: vào hộp 1, đến hạn ôn ngay, tăng wrong_count.
 * - Ôn đúng: lên 1 hộp; đúng khi đã ở hộp 5 thì coi là "đã nắm vững" (ra khỏi danh sách cần ôn).
 * - Ôn sai: về hộp 1, bỏ trạng thái nắm vững.
 * Đúng/sai luôn tính ở server từ đáp án đã chọn, không tin kết quả gửi từ trình duyệt.
 */
class MistakeService
{
    /** Gọi sau khi chấm bài thi: $wrong là danh sách question_id làm sai (không tính câu bỏ trống) */
    public function recordWrong(User $user, array $wrong): void
    {
        foreach ($wrong as $questionId) {
            $r = MistakeReview::firstOrNew(['user_id' => $user->id, 'question_id' => $questionId]);
            $r->fill([
                'box' => 1,
                'wrong_count' => $r->exists ? $r->wrong_count + 1 : 1,
                'last_wrong_at' => now(),
                'next_review_at' => now(),
                'mastered_at' => null,
            ])->save();
        }
    }

    public function review(User $user, Question $question, string $selected): MistakeReview
    {
        $r = MistakeReview::firstOrNew(['user_id' => $user->id, 'question_id' => $question->id], ['box' => 1, 'wrong_count' => 0]);
        $correct = $selected === $question->answer;

        if ($correct) {
            $wasTop = $r->box >= LeitnerService::MAX_BOX;
            $r->box = min(LeitnerService::MAX_BOX, $r->box + 1);
            $r->mastered_at = $wasTop ? now() : $r->mastered_at;
        } else {
            $r->box = 1;
            $r->wrong_count++;
            $r->last_wrong_at = now();
            $r->mastered_at = null;
        }
        $r->last_reviewed_at = now();
        $r->next_review_at = now()->addDays(LeitnerService::INTERVALS[$r->box]);
        $r->save();

        return $r;
    }

    /** Người học tự bấm "Đã nắm vững" / "Đưa lại vào sổ" */
    public function setMastered(User $user, Question $question, bool $mastered): MistakeReview
    {
        $r = MistakeReview::where(['user_id' => $user->id, 'question_id' => $question->id])->firstOrFail();
        $r->update($mastered
            ? ['mastered_at' => now(), 'box' => LeitnerService::MAX_BOX]
            : ['mastered_at' => null, 'box' => 1, 'next_review_at' => now()]);

        return $r;
    }

    public static function toArray(MistakeReview $r): array
    {
        return [
            'box' => $r->box,
            'wrong_count' => $r->wrong_count,
            'next_review_at' => $r->next_review_at,
            'mastered' => $r->mastered_at !== null,
            'due' => $r->mastered_at === null && ($r->next_review_at === null || $r->next_review_at->isPast()),
        ];
    }
}
