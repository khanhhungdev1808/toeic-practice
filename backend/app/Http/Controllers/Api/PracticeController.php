<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckAnswerRequest;
use App\Http\Resources\QuestionDetailResource;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Luyện nhanh 5 câu, không cần đăng nhập */
class PracticeController extends Controller
{
    public function daily(Request $request)
    {
        $request->validate(['category' => ['nullable', 'string']]);

        $questions = Question::query()
            ->with('choices')
            ->where('part', 5)
            ->when($request->category, fn ($q, $cat) => $q->where('category', $cat))
            ->inRandomOrder()
            ->limit(5)
            ->get();

        return QuestionResource::collection($questions);
    }

    public function check(CheckAnswerRequest $request): JsonResponse
    {
        $question = Question::with('choices')->findOrFail($request->question_id);

        return response()->json([
            'correct' => $question->answer === $request->selected,
            'question' => new QuestionDetailResource($question),
        ]);
    }
}
