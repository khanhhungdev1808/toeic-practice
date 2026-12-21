<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewWordRequest;
use App\Http\Requests\UpdateWordStatusRequest;
use App\Models\Word;
use App\Services\LeitnerService;
use Illuminate\Http\JsonResponse;

/** Tiến độ học từ: tự đánh dấu trạng thái, hoặc ghi nhận một lần ôn (lịch Leitner) */
class WordProgressController extends Controller
{
    public function __construct(private LeitnerService $leitner) {}

    /** PUT /words/{word}/progress — "đã thuộc" / "đang học" do người dùng chọn */
    public function update(UpdateWordStatusRequest $request, Word $word): JsonResponse
    {
        return response()->json($this->leitner->setStatus($request->user(), $word, $request->status));
    }

    /** POST /words/{word}/review — trả lời flashcard/quiz: nhớ thì lên hộp, quên thì về hộp 1 */
    public function review(ReviewWordRequest $request, Word $word): JsonResponse
    {
        return response()->json($this->leitner->review($request->user(), $word, $request->boolean('remembered')));
    }

    public function destroy(Word $word): JsonResponse
    {
        request()->user()->words()->detach($word->id);

        return response()->json(['word_id' => $word->id, 'status' => null]);
    }
}
