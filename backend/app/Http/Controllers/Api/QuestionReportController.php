<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuestionReportRequest;
use App\Models\Question;
use App\Models\QuestionReport;
use Illuminate\Http\JsonResponse;

class QuestionReportController extends Controller
{
    /** Mỗi người chỉ có một báo lỗi đang chờ cho một câu: gửi lại thì cập nhật, tránh rác */
    public function store(QuestionReportRequest $request, Question $question): JsonResponse
    {
        QuestionReport::updateOrCreate(
            ['user_id' => $request->user()->id, 'question_id' => $question->id, 'resolved_at' => null],
            $request->validated() + ['note' => null],
        );

        return response()->json(['message' => 'Đã gửi báo lỗi.'], 201);
    }
}
