<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Word;
use App\Services\PredictionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Thống kê tiến độ của người dùng cho trang Dashboard */
class StatsController extends Controller
{
    public function show(Request $request, PredictionService $predictions): JsonResponse
    {
        $user = $request->user();
        $submitted = $user->attempts()->whereNotNull('submitted_at');

        // Mọi câu đã trả lời: trong đề đã nộp (bỏ câu để trống) + ở phần Luyện tập, như trang gốc
        $answered = DB::table('practice_answers')->where('user_id', $user->id)
            ->select('question_id', 'is_correct', 'created_at as at')
            ->unionAll(DB::table('attempt_answers')
                ->join('attempts', 'attempts.id', '=', 'attempt_answers.attempt_id')
                ->where('attempts.user_id', $user->id)->whereNotNull('attempts.submitted_at')
                ->whereNotNull('attempt_answers.selected')
                ->select('attempt_answers.question_id', 'attempt_answers.is_correct', 'attempts.submitted_at as at'));

        // Tỉ lệ đúng theo từng dạng câu, để biết đang yếu phần nào
        $byCategory = DB::query()->fromSub($answered, 'a')
            ->join('questions', 'questions.id', '=', 'a.question_id')
            ->groupBy('questions.part', 'questions.category')
            ->selectRaw('questions.part, questions.category, count(*) as total, sum(case when a.is_correct then 1 else 0 end) as correct')
            ->get()
            ->map(fn ($r) => [
                'part' => (int) $r->part,
                'category' => $r->category,
                'total' => (int) $r->total,
                'correct' => (int) $r->correct,
                'accuracy' => $r->total ? round(100 * $r->correct / $r->total) : 0,
            ])
            ->sortBy('accuracy')->values();

        // Điểm các lượt gần nhất để vẽ biểu đồ tiến bộ
        $recent = (clone $submitted)->where('section', '!=', 'mini')->with('test:id,title')->latest('submitted_at')->limit(10)->get()
            ->reverse()->values()
            ->map(fn ($a) => [
                'id' => $a->id,
                'test' => $a->test->title,
                'submitted_at' => $a->submitted_at,
                'accuracy' => $a->total_questions ? round(100 * $a->correct_count / $a->total_questions) : 0,
                'reading_score' => $a->reading_score,
                'listening_score' => $a->listening_score,
            ]);

        $attemptCount = (clone $submitted)->count();
        $totals = DB::query()->fromSub($answered, 'a')->selectRaw('count(*) as questions, sum(case when a.is_correct then 1 else 0 end) as correct')->first();

        // Ngày có học: có nộp bài thi hoặc có ôn flashcard (12 tuần gần nhất, khớp lịch học ở trang Tiến độ)
        $since = today()->subWeeks(12);
        $days = (clone $submitted)->where('submitted_at', '>=', $since)->pluck('submitted_at')
            ->concat($user->practiceAnswers()->where('created_at', '>=', $since)->pluck('created_at'))
            ->concat($user->words()->wherePivot('last_reviewed_at', '>=', $since)->pluck('user_words.last_reviewed_at'))
            ->map(fn ($t) => CarbonImmutable::parse($t)->toDateString())
            ->unique()->sort()->values();

        // Chuỗi ngày học liên tiếp, tính lùi từ hôm nay (hôm nay chưa học thì tính từ hôm qua)
        $streak = 0;
        $day = CarbonImmutable::today();
        if (! $days->contains($day->toDateString())) {
            $day = $day->subDay();
        }
        while ($days->contains($day->toDateString())) {
            $streak++;
            $day = $day->subDay();
        }


        return response()->json([
            'activity_days' => $days,
            'streak' => $streak,
            'today' => [
                'words_reviewed' => $user->words()->wherePivot('last_reviewed_at', '>=', today())->count(),
                'attempts' => (clone $submitted)->where('submitted_at', '>=', today())->count(),
                'practice_answers' => $user->practiceAnswers()->where('created_at', '>=', today())->count(),
            ],
            'words_total' => Word::count(),
            'best_score' => (clone $submitted)->where('section', 'full')->max('total_score'),
            'latest_score' => $predictions->latestValidFullAttempt($user)?->total_score,
            'predicted' => $predictions->predict($user),
            'attempts' => $attemptCount,
            'questions_answered' => (int) $totals->questions,
            'accuracy' => $totals->questions ? round(100 * $totals->correct / $totals->questions) : null,
            'words_known' => $user->words()->wherePivot('status', 'known')->count(),
            'words_learning' => $user->words()->wherePivot('status', 'learning')->count(),
            'by_category' => $byCategory,
            'recent' => $recent,
        ]);
    }
}
