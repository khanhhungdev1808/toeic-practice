<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MistakeReview;
use App\Models\Question;
use App\Services\MistakeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Nút "Đánh dấu để ôn lại sau" trên màn luyện Part. Câu đánh dấu nằm trong Sổ tay (bảng mistake_reviews).
 * Chỉ trả id câu, không trả đáp án: màn luyện gọi API này cả khi người học chưa chọn đáp án.
 */
class BookmarkController extends Controller
{
    public function __construct(private MistakeService $service) {}

    /** GET /me/bookmarks: id các câu đã đánh dấu, để tô nút khi mở màn luyện */
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => MistakeReview::where('user_id', $request->user()->id)->whereNotNull('bookmarked_at')->pluck('question_id'),
        ]);
    }

    /** PUT /me/bookmarks/{question} {saved}: đánh dấu hoặc bỏ đánh dấu */
    public function update(Request $request, Question $question): JsonResponse
    {
        $data = $request->validate(['saved' => ['required', 'boolean']]);
        $this->service->setBookmarked($request->user(), $question, $data['saved']);

        return response()->json(['saved' => $data['saved']]);
    }
}
