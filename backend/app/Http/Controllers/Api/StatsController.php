<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Word;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Thống kê tiến độ của người dùng cho trang Dashboard */
class StatsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $submitted = $user->attempts()->whereNotNull('submitted_at');

        // Tỉ lệ đúng theo từng dạng câu, để biết đang yếu phần nào
        $byCategory = DB::table('attempt_answers')
            ->join('attempts', 'attempts.id', '=', 'attempt_answers.attempt_id')
            ->join('questions', 'questions.id', '=', 'attempt_answers.question_id')
            ->where('attempts.user_id', $user->id)
            ->groupBy('questions.part', 'questions.category')
            ->selectRaw('questions.part, questions.category, count(*) as total, sum(case when attempt_answers.is_correct then 1 else 0 end) as correct')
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
        $recent = (clone $submitted)->with('test:id,title')->latest('submitted_at')->limit(10)->get()
            ->reverse()->values()
            ->map(fn ($a) => [
                'id' => $a->id,
                'test' => $a->test->title,
                'submitted_at' => $a->submitted_at,
                'accuracy' => $a->total_questions ? round(100 * $a->correct_count / $a->total_questions) : 0,
                'reading_score' => $a->reading_score,
                'listening_score' => $a->listening_score,
            ]);

        $totals = (clone $submitted)->selectRaw('count(*) as attempts, sum(correct_count) as correct, sum(total_questions) as questions')->first();

        // Ngày có học: có nộp bài thi hoặc có ôn flashcard (12 tuần gần nhất, khớp lịch học ở trang Tiến độ)
        $since = today()->subWeeks(12);
        $days = (clone $submitted)->where('submitted_at', '>=', $since)->pluck('submitted_at')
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

        $latestFull = (clone $submitted)->whereNotNull('total_score')->latest('submitted_at')->first();

        return response()->json([
            'activity_days' => $days,
            'streak' => $streak,
            'today' => [
                'words_reviewed' => $user->words()->wherePivot('last_reviewed_at', '>=', today())->count(),
                'attempts' => (clone $submitted)->where('submitted_at', '>=', today())->count(),
            ],
            'words_total' => Word::count(),
            'best_score' => (clone $submitted)->max('total_score'),
            'latest_score' => $latestFull?->total_score,
            'attempts' => (int) $totals->attempts,
            'questions_answered' => (int) $totals->questions,
            'accuracy' => $totals->questions ? round(100 * $totals->correct / $totals->questions) : null,
            'words_known' => $user->words()->wherePivot('status', 'known')->count(),
            'words_learning' => $user->words()->wherePivot('status', 'learning')->count(),
            'by_category' => $byCategory,
            'recent' => $recent,
        ]);
    }
}
