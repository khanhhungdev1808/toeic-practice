<?php

namespace App\Services;

use App\Models\Question;
use App\Models\StudyPlan;
use App\Models\Test;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lộ trình học: chia số ngày tới ngày thi thành 3 giai đoạn, mỗi ngày vài nhiệm vụ vừa số phút đã chọn.
 * Cách xếp cố ý đơn giản và đoán trước được (không ngẫu nhiên, không AI):
 * - Ngày thường: từ vựng + luyện một dạng câu đang yếu + ôn câu sai (hoặc luyện nghe).
 * - Ngày thứ 2 (chưa biết điểm xuất phát) và mỗi ngày học thứ 7: làm bài thi.
 * - Hoàn thành hay chưa được suy ra từ hoạt động thật (câu đã làm, bài đã nộp...), không cho tự tích.
 */
class StudyPlanService
{
    private const DEFAULT_DAYS = 30;

    private const MIN_DAYS = 7;

    private const MAX_DAYS = 90;

    /** Số câu/từ tối thiểu trong ngày để coi là đã làm nhiệm vụ */
    private const DONE_ANSWERS = 5;

    private const PHASES = [
        1 => 'Nền tảng & Khắc phục điểm yếu',
        2 => 'Tăng tốc phản xạ & Bẫy đề thi',
        3 => 'Tổng ôn thực chiến & Thi thử',
    ];

    private const PART_NAMES = [1 => 'Mô tả tranh', 2 => 'Hỏi – đáp', 3 => 'Đoạn hội thoại', 4 => 'Bài nói ngắn', 5 => 'Ngữ pháp & Từ vựng', 6 => 'Điền đoạn văn', 7 => 'Đọc hiểu'];

    public function __construct(private PredictionService $predictions) {}

    public function planFor(User $user): StudyPlan
    {
        return StudyPlan::firstOrCreate(['user_id' => $user->id], ['start_date' => today()]);
    }

    public function build(StudyPlan $plan): array
    {
        $user = $plan->user;
        $today = CarbonImmutable::today();
        $length = $this->length($plan, $user);
        $focus = $this->focusList($plan);
        $stored = $plan->days()->get()->keyBy(fn ($d) => $d->date->toDateString());
        $dueMistakes = $this->dueMistakes($user);
        $needsBaseline = ! $plan->current_score && ! $this->predictions->latestValidFullAttempt($user);
        $activity = $this->activity($user, $plan->start_date);

        $days = [];
        $study = 0; // số thứ tự ngày CÓ HỌC (bỏ ngày nghỉ)
        for ($i = 0; $i < $length; $i++) {
            $date = $plan->start_date->addDays($i);
            $key = $date->toDateString();
            $rest = $this->isRest($date, $plan->days_per_week);
            $phase = $i < $length * 0.5 ? 1 : ($i < $length * 0.85 ? 2 : 3);

            $row = $stored->get($key);
            $tasks = $row ? $row->tasks
                : ($rest ? [] : $this->tasks($study, $phase, $user->daily_minutes ?? 30, $focus, $dueMistakes, $needsBaseline));
            if (! $rest || $row) {
                $study++;
            }

            if ($date->lte($today)) {
                // Đã xong thì giữ nguyên là xong, dù dữ liệu gốc (vd. ngày ôn từ) bị ghi đè sau đó
                $tasks = array_map(fn ($t) => ['done' => $t['done'] || $this->isDone($t, $activity, $key)] + $t, $tasks);
                if (! $row || $row->tasks != $tasks) {
                    $plan->days()->updateOrCreate(['date' => $date], ['tasks' => $tasks]);
                }
            }

            $days[] = ['n' => $i + 1, 'date' => $key, 'phase' => $phase, 'rest' => $tasks === [], 'tasks' => $tasks];
        }

        return [
            'days' => $days,
            'phases' => self::PHASES,
            'review_due' => $dueMistakes,
            'start_estimate' => $this->startEstimate($plan, $user),
        ];
    }

    /** Đổi cài đặt thì xếp lại từ hôm nay; ngày đã có nhiệm vụ hoàn thành được giữ nguyên */
    public function reschedule(StudyPlan $plan): void
    {
        $plan->days()->whereDate('date', '>=', today())->get()
            ->reject(fn ($d) => collect($d->tasks)->contains('done', true))
            ->each->delete();
    }

    private function length(StudyPlan $plan, User $user): int
    {
        if (! $user->exam_date) {
            return self::DEFAULT_DAYS;
        }
        $days = (int) $plan->start_date->diffInDays(CarbonImmutable::parse($user->exam_date)->startOfDay(), false);

        return max(self::MIN_DAYS, min(self::MAX_DAYS, $days));
    }

    private function isRest(CarbonImmutable $date, int $daysPerWeek): bool
    {
        return ($daysPerWeek <= 6 && $date->isSunday()) || ($daysPerWeek <= 5 && $date->isSaturday());
    }

    /**
     * Các dạng câu xếp theo mức đáng luyện: càng sai nhiều, càng nhiều câu trong kho, càng được ưu tiên.
     * Part người học chọn ưu tiên được nhân đôi.
     */
    private function focusList(StudyPlan $plan): Collection
    {
        $stats = DB::table('practice_answers')->where('user_id', $plan->user_id)
            ->join('questions', 'questions.id', '=', 'practice_answers.question_id')
            ->groupBy('questions.part', 'questions.category')
            ->selectRaw('questions.part, questions.category, count(*) as total, sum(case when is_correct then 1 else 0 end) as correct')
            ->get()->keyBy(fn ($r) => "{$r->part}|{$r->category}");

        $priority = $plan->priority_parts ?? [];

        return Question::query()->whereNotNull('category')
            ->groupBy('part', 'category')->selectRaw('part, category, count(*) as total')
            ->orderBy('part')->orderBy('category')->get()
            ->map(function ($c) use ($stats, $priority) {
                $s = $stats->get("{$c->part}|{$c->category}");
                $wrongRate = $s ? 1 - $s->correct / $s->total : 0.5; // chưa làm: coi như trung bình

                return [
                    'part' => (int) $c->part,
                    'category' => $c->category,
                    'weight' => (0.1 + $wrongRate) * log(1 + $c->total) * (in_array((int) $c->part, $priority) ? 2 : 1),
                ];
            })
            ->sortByDesc('weight')->values();
    }

    private function tasks(int $study, int $phase, int $minutes, Collection $focus, int $dueMistakes, bool $needsBaseline): array
    {
        $review = $this->task('review', 'notebook', 'Ôn lại câu từng làm sai', 'Làm lại trước khi đọc lời giải.', max(5, (int) round($minutes * 0.2)), '/hoc/so-tay');

        // Ngày làm bài thi
        $baseline = $study === 1 && $needsBaseline;
        if ($baseline || $study % 7 === 6) {
            $section = $baseline || $phase === 1 ? 'mini' : ($phase === 2 ? 'rc' : 'full');

            return [$this->examTask($section, $baseline), $review];
        }

        // Luân phiên trong 6 dạng đáng luyện nhất, để không ngày nào giống hệt ngày trước
        $pick = $focus->isEmpty() ? ['part' => 5, 'category' => null] : $focus[$study % min(6, $focus->count())];
        $name = $pick['category'] ?? self::PART_NAMES[$pick['part']];
        $tasks = [
            $this->task('vocab', 'vocab', 'Học từ mới & ôn từ sắp quên', 'Thử nhớ nghĩa trước khi lật thẻ.', max(5, (int) round($minutes * 0.3)), '/hoc/flashcard'),
            $this->task('practice', 'practice', "Luyện Part {$pick['part']}: {$name}", 'Chọn theo dạng câu bạn đang cần củng cố.', max(5, (int) round($minutes * 0.5)),
                "/luyen-tap/part/{$pick['part']}".($pick['category'] ? '?category='.rawurlencode($pick['category']) : ''), $pick['part'], $pick['category']),
        ];

        if ($dueMistakes > 0) {
            $tasks[] = $review;
        } else {
            $part = $study % 4 + 1;
            $tasks[] = $this->task('listening', 'practice', "Luyện nghe Part {$part}: ".self::PART_NAMES[$part], 'Nghe xong, mở lời thoại để xem chỗ mình nghe sót.',
                max(5, (int) round($minutes * 0.2)), "/luyen-tap/part/{$part}?mode=mix", $part);
        }

        return $tasks;
    }

    private function examTask(string $section, bool $baseline): array
    {
        $test = Test::query()->where('is_published', true)->withCount('questions')->orderByDesc('questions_count')->orderBy('id')->first();
        $link = $test ? "/de-thi/{$test->slug}".($section === 'full' ? '' : "?section={$section}") : '/de-thi';
        [$title, $desc, $minutes] = match (true) {
            $baseline => ['Mini test: đo điểm xuất phát', 'Để lộ trình biết bạn đang ở đâu.', 20],
            $section === 'mini' => ['Mini test 25 câu', 'Kiểm tra nhanh sau một chặng.', 20],
            $section === 'rc' => ['Thi thử Reading 100 câu', 'Canh đúng 75 phút.', 75],
            default => ['Thi thử đủ 200 câu', 'Làm liền 120 phút như thi thật.', 120],
        };

        return $this->task('exam', 'exam', $title, $desc, $minutes, $link) + ['section' => $section];
    }

    private function task(string $key, string $type, string $title, string $desc, int $minutes, string $link, ?int $part = null, ?string $category = null): array
    {
        return compact('key', 'type', 'title', 'desc', 'minutes', 'link', 'part', 'category') + ['done' => false];
    }

    /** Hoạt động thật của người học từ ngày bắt đầu, gom theo ngày */
    private function activity(User $user, CarbonImmutable $from): array
    {
        $count = fn (Collection $rows) => $rows->countBy()->all();
        $day = fn ($t) => CarbonImmutable::parse($t)->toDateString();

        return [
            'parts' => $count(DB::table('practice_answers')->where('user_id', $user->id)->where('practice_answers.created_at', '>=', $from)
                ->join('questions', 'questions.id', '=', 'practice_answers.question_id')
                ->get(['practice_answers.created_at as at', 'questions.part'])
                ->map(fn ($r) => $day($r->at).'|'.$r->part)),
            'words' => $count($user->words()->wherePivot('last_reviewed_at', '>=', $from)->pluck('user_words.last_reviewed_at')->map($day)),
            'reviews' => $count(DB::table('mistake_reviews')->where('user_id', $user->id)->where('last_reviewed_at', '>=', $from)->pluck('last_reviewed_at')->map($day)),
            'exams' => $user->attempts()->where('submitted_at', '>=', $from)->get(['submitted_at', 'section'])
                ->map(fn ($a) => $day($a->submitted_at).'|'.$a->section)->flip()->all(),
        ];
    }

    private function isDone(array $task, array $activity, string $date): bool
    {
        return match ($task['type']) {
            'vocab' => ($activity['words'][$date] ?? 0) >= self::DONE_ANSWERS,
            'practice' => ($activity['parts']["{$date}|{$task['part']}"] ?? 0) >= self::DONE_ANSWERS,
            'notebook' => ($activity['reviews'][$date] ?? 0) >= 1,
            // Làm cả đề thì cũng tính cho ngày hẹn mini test
            'exam' => isset($activity['exams']["{$date}|{$task['section']}"]) || isset($activity['exams']["{$date}|full"]),
            default => false,
        };
    }

    private function dueMistakes(User $user): int
    {
        return DB::table('mistake_reviews')->where('user_id', $user->id)->whereNull('mastered_at')
            ->where(fn ($q) => $q->whereNull('next_review_at')->orWhere('next_review_at', '<=', now()))
            ->count();
    }

    /** @return array{score:int, source:string} điểm tự nhập, hoặc điểm dự đoán, hoặc tạm đoán 450 */
    private function startEstimate(StudyPlan $plan, User $user): array
    {
        if ($plan->current_score) {
            return ['score' => $plan->current_score, 'source' => 'input'];
        }
        $p = $this->predictions->predict($user);

        return $p ? ['score' => $p['score'], 'source' => 'predicted'] : ['score' => 450, 'source' => 'guess'];
    }
}
