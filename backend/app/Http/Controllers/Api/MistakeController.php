<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionDetailResource;
use App\Models\MistakeReview;
use App\Models\Question;
use App\Services\MistakeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * "Sổ tay": câu đã làm sai, ôn lại theo hộp Leitner (bảng mistake_reviews).
 * Câu đến hạn ôn đứng trước, rồi tới câu chưa đến hạn, câu đã nắm vững ở cuối.
 */
class MistakeController extends Controller
{
    public function __construct(private MistakeService $service) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['part' => ['nullable', 'integer', 'between:1,7']]);
        $user = $request->user();

        $reviews = MistakeReview::where('user_id', $user->id)
            ->with(['question' => fn ($q) => $q->with(['choices', 'group'])])
            ->whereHas('question', fn ($q) => $q->when($request->part, fn ($q, $part) => $q->where('part', $part)))
            ->get()
            ->sortBy(fn ($r) => [$r->mastered_at ? 1 : 0, $r->next_review_at?->timestamp ?? 0])
            ->take(300)
            ->values();

        // Lần chọn sai gần nhất + tên đề, để hiện "Bạn đã chọn B ở đề ..."
        $last = DB::table('attempt_answers')
            ->join('attempts', 'attempts.id', '=', 'attempt_answers.attempt_id')
            ->join('tests', 'tests.id', '=', 'attempts.test_id')
            ->where('attempts.user_id', $user->id)
            ->where('attempt_answers.is_correct', false)
            ->whereIn('attempt_answers.question_id', $reviews->pluck('question_id'))
            ->orderBy('attempt_answers.id')
            ->get(['attempt_answers.question_id', 'attempt_answers.selected', 'attempts.submitted_at', 'tests.title as test'])
            ->keyBy('question_id');

        return response()->json([
            'data' => $reviews->map(fn (MistakeReview $r) => (new QuestionDetailResource($r->question))->resolve() + [
                'selected' => $last[$r->question_id]->selected ?? null,
                'test' => $last[$r->question_id]->test ?? null,
                'answered_at' => $last[$r->question_id]->submitted_at ?? $r->last_wrong_at,
                'review' => MistakeService::toArray($r),
            ]),
            'parts' => Question::whereIn('id', $reviews->where('mastered_at', null)->pluck('question_id'))->reorder()
                ->selectRaw('part, count(*) as total')->groupBy('part')->pluck('total', 'part'),
            'due' => $reviews->filter(fn ($r) => MistakeService::toArray($r)['due'])->count(),
        ]);
    }

    /** POST /me/mistakes/{question}/review {selected}: làm lại một câu trong sổ */
    public function review(Request $request, Question $question): JsonResponse
    {
        $data = $request->validate(['selected' => ['required', 'string', 'in:A,B,C,D']]);
        $r = $this->service->review($request->user(), $question, $data['selected']);

        return response()->json(['correct' => $data['selected'] === $question->answer] + MistakeService::toArray($r));
    }

    /** PUT /me/mistakes/{question} {mastered}: tự đánh dấu đã nắm vững / đưa lại vào sổ */
    public function update(Request $request, Question $question): JsonResponse
    {
        $data = $request->validate(['mastered' => ['required', 'boolean']]);
        $r = $this->service->setMastered($request->user(), $question, $data['mastered']);

        return response()->json(MistakeService::toArray($r));
    }
}
