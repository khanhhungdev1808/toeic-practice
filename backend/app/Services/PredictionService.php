<?php

namespace App\Services;

use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Điểm dự đoán ở trang Tiến độ, theo đúng quy tắc của trang gốc (đọc từ mã chạy ở trình duyệt của họ):
 * 1. Ưu tiên lượt thi full gần nhất HỢP LỆ: đề đủ 200 câu, làm ít nhất 80% số câu, điểm > 10.
 *    Lượt làm vài câu rồi nộp không phản ánh trình độ nên bị bỏ qua.
 * 2. Chưa có thì ước lượng từ các câu đã làm (luyện tập + câu đã trả lời trong đề), cần từ 50 câu:
 *    tính % đúng riêng Nghe và Đọc rồi tra cùng bảng quy đổi với phần chấm đề.
 * 3. Không đủ dữ liệu thì trả null để giao diện hiện "Chưa đủ dữ liệu để dự đoán điểm".
 */
class PredictionService
{
    public const FULL_TEST_QUESTIONS = 200;

    public const MIN_ANSWERED_RATIO = 0.8;

    public const MIN_PRACTICE_ANSWERS = 50;

    public function __construct(private ScoreService $scores) {}

    /** @return array{score:int, listening:int, reading:int, source:string, answered:int}|null */
    public function predict(User $user): ?array
    {
        return $this->fromFullTest($user) ?? $this->fromAnswers($user);
    }

    /** Lượt thi full hợp lệ gần nhất (dùng chung cho dự đoán ở thời điểm nhập điểm thi thật) */
    public function latestValidFullAttempt(User $user, ?string $before = null)
    {
        return $user->attempts()
            ->whereNotNull('submitted_at')->whereNotNull('total_score')
            ->where('total_score', '>', 10)
            ->where('total_questions', '>=', self::FULL_TEST_QUESTIONS)
            ->when($before, fn ($q) => $q->where('submitted_at', '<=', $before))
            ->whereRaw('answered_count >= ? * total_questions', [self::MIN_ANSWERED_RATIO])
            ->latest('submitted_at')
            ->first();
    }

    private function fromFullTest(User $user): ?array
    {
        $a = $this->latestValidFullAttempt($user);

        return $a ? [
            'score' => $a->total_score,
            'listening' => $a->listening_score,
            'reading' => $a->reading_score,
            'source' => 'full',
            'answered' => $a->answered_count,
        ] : null;
    }

    private function fromAnswers(User $user): ?array
    {
        // Gộp câu luyện tập và câu đã trả lời trong các lượt thi đã nộp
        $rows = DB::query()->fromSub(
            DB::table('practice_answers')->where('user_id', $user->id)->select('question_id', 'is_correct')
                ->unionAll(DB::table('attempt_answers')
                    ->join('attempts', 'attempts.id', '=', 'attempt_answers.attempt_id')
                    ->where('attempts.user_id', $user->id)->whereNotNull('attempts.submitted_at')
                    ->whereNotNull('attempt_answers.selected')
                    ->select('attempt_answers.question_id', 'attempt_answers.is_correct')),
            'a'
        )
            ->join('questions', 'questions.id', '=', 'a.question_id')
            ->selectRaw('case when questions.part in ('.implode(',', Question::LISTENING_PARTS).') then 1 else 0 end as listening, count(*) as total, sum(case when a.is_correct then 1 else 0 end) as correct')
            ->groupBy('listening')
            ->get()->keyBy('listening');

        $answered = (int) $rows->sum('total');
        if ($answered < self::MIN_PRACTICE_ANSWERS) {
            return null;
        }
        $l = $rows->get(1);
        $r = $rows->get(0);
        // Chỉ luyện một kỹ năng thì tạm lấy tỉ lệ đó cho kỹ năng còn lại (ước lượng thô)
        $l ??= $r;
        $r ??= $l;
        $listening = $this->scores->listening((int) $l->correct, (int) $l->total);
        $reading = $this->scores->reading((int) $r->correct, (int) $r->total);

        return [
            'score' => $listening + $reading,
            'listening' => $listening,
            'reading' => $reading,
            'source' => 'practice',
            'answered' => $answered,
        ];
    }
}
