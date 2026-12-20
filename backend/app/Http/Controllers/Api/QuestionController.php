<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionDetailResource;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Ngân hàng câu hỏi công khai (có lời giải) */
class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'part' => ['nullable', 'integer', 'between:1,7'],
            'category' => ['nullable', 'string'],
            'level' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $questions = Question::query()
            ->with(['choices', 'group'])
            ->when($request->part, fn ($q, $part) => $q->where('part', $part))
            ->when($request->category, fn ($q, $cat) => $q->where('category', $cat))
            ->when($request->level, fn ($q, $level) => $q->where('level', $level))
            ->when($request->search, fn ($q, $s) => $q->where('stem', 'like', "%$s%"))
            ->orderBy('id')
            ->paginate($request->integer('per_page', 20));

        return QuestionDetailResource::collection($questions);
    }

    public function show(Question $question): QuestionDetailResource
    {
        return new QuestionDetailResource($question->load('choices'));
    }

    /** Danh sách dạng câu kèm số lượng, dùng cho bộ lọc */
    public function categories(): JsonResponse
    {
        $rows = Question::query()
            ->selectRaw('part, category, count(*) as total')
            ->groupBy('part', 'category')
            ->orderBy('part')->orderByDesc('total')
            ->get();

        return response()->json(['data' => $rows]);
    }
}
