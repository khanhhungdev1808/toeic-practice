<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\UserTip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Mẹo đã lưu và kết quả "Kiểm tra 10s" của người học (giống /api/tips trang gốc) */
class TipProgressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $rows = UserTip::where('user_id', $request->user()->id)->get();

        return response()->json([
            'saved' => $rows->where('saved', true)->pluck('question_id')->values(),
            'results' => (object) $rows->whereNotNull('result')->pluck('result', 'question_id')->all(),
        ]);
    }

    /** PUT /me/tips/{question} {saved?, result?}: chỉ đổi trường được gửi lên */
    public function update(Request $request, Question $question): JsonResponse
    {
        $data = $request->validate([
            'saved' => ['sometimes', 'boolean'],
            'result' => ['sometimes', 'nullable', 'in:verified,needs_review'],
        ]);
        $tip = UserTip::updateOrCreate(['user_id' => $request->user()->id, 'question_id' => $question->id], $data);

        return response()->json(['question_id' => $question->id, 'saved' => $tip->saved, 'result' => $tip->result]);
    }
}
