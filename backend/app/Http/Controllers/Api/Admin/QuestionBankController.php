<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionSummaryResource;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tìm câu để đưa vào đề. Kết quả trả theo "khối": câu thuộc nhóm (Part 3, 4, 6, 7) đi cùng cả nhóm,
 * vì đề thi không được tách rời các câu dùng chung một đoạn.
 */
class QuestionBankController extends Controller
{
    private const MAX_BLOCKS = 15;

    public function __invoke(Request $request): JsonResponse
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100'], 'part' => ['nullable', 'integer', 'between:1,7']]);

        $matches = Question::query()
            ->when($request->part, fn ($q, $p) => $q->where('part', $p))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where('stem', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->orderBy('part')->orderBy('id')
            ->limit(120)->get(['id', 'question_group_id']);

        $keys = $matches->map(fn ($q) => $q->question_group_id ? "g{$q->question_group_id}" : "q{$q->id}")
            ->unique()->take(self::MAX_BLOCKS);
        $ids = fn (string $type) => $keys->filter(fn ($k) => $k[0] === $type)->map(fn ($k) => (int) substr($k, 1))->values();

        $questions = Question::with('group')
            ->whereIn('id', $ids('q'))->orWhereIn('question_group_id', $ids('g'))
            ->orderBy('id')->get()
            ->groupBy(fn ($q) => $q->question_group_id ? "g{$q->question_group_id}" : "q{$q->id}");

        return response()->json(['data' => $keys->map(fn ($k) => QuestionSummaryResource::collection($questions[$k])->resolve())->values()]);
    }
}
