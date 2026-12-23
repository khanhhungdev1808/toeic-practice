<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitAttemptRequest;
use App\Http\Resources\AttemptResource;
use App\Http\Resources\QuestionDetailResource;
use App\Http\Resources\QuestionResource;
use App\Models\Attempt;
use App\Models\Test;
use App\Services\MistakeService;
use App\Services\ScoreService;
use App\Services\SectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Làm đề: bắt đầu -> nộp bài -> xem lại */
class AttemptController extends Controller
{
    /** Số giây cho phép nộp trễ (độ trễ mạng) */
    private const GRACE_SECONDS = 30;

    public function index(Request $request)
    {
        $attempts = $request->user()->attempts()
            ->with('test')
            ->whereNotNull('submitted_at')
            ->latest('submitted_at')
            ->paginate(20);

        return AttemptResource::collection($attempts);
    }

    /** Bắt đầu làm đề. Nếu đang có lượt chưa nộp (cùng kiểu thi) và còn giờ thì làm tiếp lượt đó. */
    public function store(Request $request, Test $test, SectionService $sections): JsonResponse
    {
        abort_unless($test->is_published, 404);
        $user = $request->user();
        $section = $request->validate(['section' => ['nullable', 'in:'.implode(',', SectionService::SECTIONS)]])['section'] ?? 'full';

        $attempt = $user->attempts()
            ->where('test_id', $test->id)
            ->where('section', $section)
            ->whereNull('submitted_at')
            ->where('deadline_at', '>', now())
            ->latest()
            ->first();

        $questions = $sections->questions($test, $section, ['choices', 'group']);
        abort_if($questions->isEmpty(), 422, 'Đề này không có câu cho phần thi đã chọn.');

        if (! $attempt) {
            $attempt = $user->attempts()->create([
                'test_id' => $test->id,
                'section' => $section,
                'started_at' => now(),
                'deadline_at' => now()->addMinutes($sections->minutes($test, $section)),
                'total_questions' => $questions->count(),
            ]);
        }

        return response()->json([
            'attempt' => new AttemptResource($attempt->load('test')),
            'questions' => QuestionResource::collection($questions), // KHÔNG có đáp án
            'server_time' => now(),
        ], $attempt->wasRecentlyCreated ? 201 : 200);
    }

    public function submit(SubmitAttemptRequest $request, Attempt $attempt, ScoreService $score, MistakeService $mistakes, SectionService $sections): AttemptResource|JsonResponse
    {
        $this->authorizeOwner($request, $attempt);

        if ($attempt->isSubmitted()) {
            return response()->json(['message' => 'Bài này đã được nộp.'], 409);
        }
        // Nộp sau khi hết giờ (cộng thêm thời gian bù độ trễ) vẫn được chấm,
        // nhưng đánh dấu để giao diện biết là bài nộp trễ.
        $late = now()->greaterThan($attempt->deadline_at->copy()->addSeconds(self::GRACE_SECONDS));

        $answers = $request->validated('answers');
        $questions = $sections->questions($attempt->test, $attempt->section);

        DB::transaction(function () use ($attempt, $answers, $questions, $score, $mistakes) {
            $listening = ['correct' => 0, 'total' => 0];
            $reading = ['correct' => 0, 'total' => 0];
            $rows = [];

            foreach ($questions as $q) {
                $selected = $answers[$q->id] ?? null;
                $isCorrect = $selected === $q->answer;
                $bucket = $q->isListening() ? 'listening' : 'reading';
                ${$bucket}['total']++;
                ${$bucket}['correct'] += (int) $isCorrect;

                $rows[] = [
                    'attempt_id' => $attempt->id,
                    'question_id' => $q->id,
                    'selected' => $selected,
                    'is_correct' => $isCorrect,
                ];
            }

            $attempt->answers()->insert($rows);
            // Câu chọn sai (không tính bỏ trống) vào Sổ tay, hộp Leitner 1
            $mistakes->recordWrong($attempt->user, collect($rows)->where('is_correct', false)->whereNotNull('selected')->pluck('question_id')->all());

            $lScore = $score->listening($listening['correct'], $listening['total']);
            $rScore = $score->reading($reading['correct'], $reading['total']);

            $attempt->update([
                'submitted_at' => now(),
                'correct_count' => $listening['correct'] + $reading['correct'],
                'answered_count' => collect($rows)->whereNotNull('selected')->count(),
                'listening_correct' => $listening['total'] ? $listening['correct'] : null,
                'reading_correct' => $reading['total'] ? $reading['correct'] : null,
                'listening_score' => $lScore,
                'reading_score' => $rScore,
                // tổng điểm chỉ có ý nghĩa khi đề có cả hai kỹ năng
                'total_score' => ($lScore !== null && $rScore !== null) ? $lScore + $rScore : null,
            ]);
        });

        return (new AttemptResource($attempt->fresh('test')))->additional(['late' => $late]);
    }

    /** Xem lại bài đã nộp: có đáp án, lời giải và lựa chọn của người làm */
    public function show(Request $request, Attempt $attempt, SectionService $sections): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);
        abort_unless($attempt->isSubmitted(), 403, 'Bài chưa nộp.');

        $selected = $attempt->answers()->pluck('selected', 'question_id');
        $questions = $sections->questions($attempt->test, $attempt->section, ['choices', 'group']);

        return response()->json([
            'attempt' => new AttemptResource($attempt->load('test')),
            'questions' => $questions->map(fn ($q) => (new QuestionDetailResource($q))->resolve() + [
                'selected' => $selected[$q->id] ?? null,
            ]),
        ]);
    }

    private function authorizeOwner(Request $request, Attempt $attempt): void
    {
        // không cho xem/nộp bài của người khác (trả 404 để không lộ là bài có tồn tại)
        abort_unless($attempt->user_id === $request->user()->id, 404);
    }
}
