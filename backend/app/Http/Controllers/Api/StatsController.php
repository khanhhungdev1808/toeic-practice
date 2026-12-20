<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

        return response()->json([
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
