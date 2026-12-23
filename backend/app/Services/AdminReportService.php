<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\PracticeAnswer;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\Test;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Số liệu cho trang Tổng quan và trang chi tiết người dùng của admin. Admin không tính là người học. */
class AdminReportService
{
    private const MAX_ISSUES = 10;

    public function overview(): array
    {
        $since = now()->subDays(7);
        $learners = fn () => User::where('role', '!=', 'admin');

        // "có học" = làm đề, luyện tập hoặc ôn từ
        $active = Attempt::where('started_at', '>=', $since)->pluck('user_id')
            ->merge(PracticeAnswer::where('created_at', '>=', $since)->distinct()->pluck('user_id'))
            ->merge(DB::table('user_words')->where('last_reviewed_at', '>=', $since)->distinct()->pluck('user_id'))
            ->unique();

        $flawed = [];
        $flawedCount = 0;
        foreach (Question::with('group')->lazyById(500) as $question) {
            if ($issues = $question->issues()) {
                if (++$flawedCount <= self::MAX_ISSUES) {
                    $flawed[] = ['id' => $question->id, 'code' => $question->code, 'part' => $question->part, 'issues' => $issues];
                }
            }
        }

        return [
            'users' => [
                'total' => $learners()->count(),
                'new_this_week' => $learners()->where('created_at', '>=', $since)->count(),
                'active_this_week' => $learners()->whereIn('id', $active)->count(),
                'locked' => $learners()->whereNotNull('locked_at')->count(),
            ],
            'activity' => [
                'attempts_this_week' => Attempt::where('submitted_at', '>=', $since)->count(),
                'practice_this_week' => PracticeAnswer::where('created_at', '>=', $since)->count(),
            ],
            'content' => [
                'questions_by_part' => Question::selectRaw('part, count(*) as total')->groupBy('part')->orderBy('part')->pluck('total', 'part'),
                'tests_published' => Test::where('is_published', true)->count(),
                'tests_hidden' => Test::where('is_published', false)->count(),
                'open_reports' => QuestionReport::whereNull('resolved_at')->count(),
                'flawed_count' => $flawedCount,
                'flawed' => $flawed,
            ],
            'recent_attempts' => Attempt::with(['user', 'test'])->whereNotNull('submitted_at')->latest('submitted_at')->limit(8)->get()
                ->map(fn ($a) => $this->attemptRow($a) + ['user' => ['id' => $a->user->id, 'name' => $a->user->name]]),
        ];
    }

    public function progress(User $user): array
    {
        return [
            'attempts' => $user->attempts()->with('test')->whereNotNull('submitted_at')->latest('submitted_at')->limit(20)->get()
                ->map(fn ($a) => $this->attemptRow($a)),
            'practice_by_part' => $user->practiceAnswers()->join('questions', 'questions.id', '=', 'practice_answers.question_id')
                ->selectRaw('questions.part as part, count(*) as total, sum(case when practice_answers.is_correct then 1 else 0 end) as correct')
                ->groupBy('questions.part')->orderBy('questions.part')->get()
                ->map(fn ($r) => ['part' => (int) $r->part, 'total' => (int) $r->total, 'correct' => (int) $r->correct]),
            'words_learned' => $user->words()->wherePivotNotNull('last_reviewed_at')->count(),
            'writing_count' => $user->writingSubmissions()->count(),
        ];
    }

    private function attemptRow(Attempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'test' => $attempt->test->title,
            'section' => $attempt->section,
            'correct' => $attempt->correct_count,
            'total' => $attempt->total_questions,
            'score' => $attempt->total_score,
            'submitted_at' => $attempt->submitted_at,
        ];
    }
}
