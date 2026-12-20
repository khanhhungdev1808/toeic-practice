<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionDetailResource;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** "Sổ tay": các câu đã làm sai trong những lần thi, để ôn lại */
class MistakeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['part' => ['nullable', 'integer', 'between:1,7']]);
        $user = $request->user();

        // Mỗi câu chỉ lấy lần trả lời gần nhất. Nếu lần gần nhất đã đúng thì coi như đã sửa được lỗi.
        $latest = DB::table('attempt_answers')
            ->join('attempts', 'attempts.id', '=', 'attempt_answers.attempt_id')
            ->where('attempts.user_id', $user->id)
            ->groupBy('attempt_answers.question_id')
            ->selectRaw('max(attempt_answers.id) as id');

        $rows = DB::table('attempt_answers')
            ->joinSub($latest, 'latest', 'latest.id', '=', 'attempt_answers.id')
            ->join('attempts', 'attempts.id', '=', 'attempt_answers.attempt_id')
            ->join('tests', 'tests.id', '=', 'attempts.test_id')
            ->where('attempt_answers.is_correct', false)
            ->whereNotNull('attempt_answers.selected') // bỏ trống không tính là "sai"
            ->select('attempt_answers.question_id', 'attempt_answers.selected', 'attempts.submitted_at', 'tests.title as test')
            ->orderByDesc('attempts.submitted_at')
            ->limit(200)
            ->get()
            ->keyBy('question_id');

        $questions = Question::with(['choices', 'group'])
            ->whereIn('id', $rows->keys())
            ->when($request->part, fn ($q, $part) => $q->where('part', $part))
            ->get()
            ->sortByDesc(fn ($q) => $rows[$q->id]->submitted_at)
            ->values();

        return response()->json([
            'data' => $questions->map(fn ($q) => (new QuestionDetailResource($q))->resolve() + [
                'selected' => $rows[$q->id]->selected,
                'test' => $rows[$q->id]->test,
                'answered_at' => $rows[$q->id]->submitted_at,
            ]),
            // số câu sai theo Part, để hiện trên bộ lọc
            'parts' => Question::whereIn('id', $rows->keys())->reorder()
                ->selectRaw('part, count(*) as total')->groupBy('part')->pluck('total', 'part'),
        ]);
    }
}
