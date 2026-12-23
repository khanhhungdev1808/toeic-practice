<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Tìm câu cần xem lại: người học báo lỗi, hoặc quá nhiều người làm sai (có thể sai đáp án). */
class QuestionQualityService
{
    /** Ít lượt làm hơn thì tỉ lệ sai chưa nói lên điều gì */
    public const MIN_ANSWERS = 5;

    public const MIN_WRONG_PERCENT = 70;

    public function openReports(): array
    {
        return QuestionReport::with(['user', 'question'])->whereNull('resolved_at')->latest()->limit(100)->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'reason' => $r->reason,
                'note' => $r->note,
                'created_at' => $r->created_at,
                'user' => $r->user->name,
                'question' => $this->summary($r->question),
            ])->all();
    }

    public function suspicious(): array
    {
        // gộp cả bài thi và luyện tập, bỏ câu để trống
        $answers = DB::table('attempt_answers')->select('question_id', 'selected', 'is_correct')->whereNotNull('selected')
            ->unionAll(DB::table('practice_answers')->select('question_id', 'selected', 'is_correct'));

        $rows = DB::query()->fromSub($answers, 'a')
            ->selectRaw('question_id, count(*) as total, sum(case when is_correct then 0 else 1 end) as wrong')
            ->groupBy('question_id')
            ->havingRaw('count(*) >= ? and sum(case when is_correct then 0 else 1 end) * 100 >= count(*) * ?', [self::MIN_ANSWERS, self::MIN_WRONG_PERCENT])
            ->orderByRaw('sum(case when is_correct then 0 else 1 end) * 1.0 / count(*) desc')
            ->limit(30)->get();

        $ids = $rows->pluck('question_id');
        $questions = Question::whereIn('id', $ids)->get()->keyBy('id');
        $picks = DB::query()->fromSub($answers, 'a')->whereIn('question_id', $ids)
            ->selectRaw('question_id, selected, count(*) as total')->groupBy('question_id', 'selected')
            ->orderByDesc('total')->get()->groupBy('question_id');

        return $rows->map(fn ($r) => [
            'question' => $this->summary($questions[$r->question_id]),
            'total' => (int) $r->total,
            'wrong' => (int) $r->wrong,
            // phương án được chọn nhiều nhất: khác đáp án là dấu hiệu đáng ngờ nhất
            'top_choice' => $picks[$r->question_id]->first()->selected,
        ])->all();
    }

    private function summary(Question $question): array
    {
        return [
            'id' => $question->id,
            'code' => $question->code,
            'part' => $question->part,
            'stem' => Str::limit($question->stem ?? '', 110),
            'answer' => $question->answer,
        ];
    }
}
