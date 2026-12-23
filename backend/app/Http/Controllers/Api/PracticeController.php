<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckAnswerRequest;
use App\Http\Resources\QuestionDetailResource;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Models\QuestionGroup;
use App\Services\TranscriptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Luyện tập không tính giờ, không cần đăng nhập: chấm từng câu ngay khi chọn */
class PracticeController extends Controller
{
    /** Part có câu lẻ; các Part còn lại luyện theo nhóm câu (đoạn hội thoại, đoạn văn) */
    private const SINGLE_PARTS = [1, 2, 5];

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

    /**
     * Một lượt luyện theo Part (và dạng câu nếu có).
     * Part 1, 2, 5: lấy ngẫu nhiên `size` câu (mặc định 10).
     * Part 3, 4, 6, 7: lấy ngẫu nhiên `size` nhóm (mặc định 3) và tất cả câu trong nhóm,
     * vì câu hỏi của các Part này phải đi kèm đoạn hội thoại/đoạn văn chung.
     * Có `test` (slug đề): lấy hết câu của Part đó trong đề, theo thứ tự, để luyện riêng 1 Part của 1 đề.
     */
    public function part(Request $request, int $part)
    {
        abort_unless($part >= 1 && $part <= 7, 404);
        $request->validate([
            'category' => ['nullable', 'string'],
            'size' => ['nullable', 'integer', 'between:1,30'],
            'test' => ['nullable', 'string', 'exists:tests,slug'],
        ]);
        $category = $request->category;
        $test = $request->test;
        // Lọc câu thuộc đề (quan hệ nhiều-nhiều questions <-> tests)
        // đề đang ẩn thì coi như không có, giống trang chi tiết đề
        $inTest = fn ($q) => $q->whereHas('tests', fn ($t) => $t->where('slug', $test)->where('is_published', true));

        if (in_array($part, self::SINGLE_PARTS)) {
            $questions = Question::query()
                ->with(['choices', 'group'])
                ->where('part', $part)
                ->when($category, fn ($q) => $q->where('category', $category))
                ->when($test, $inTest, fn ($q) => $q->inRandomOrder()->limit($request->integer('size', 10)))
                ->when($test, fn ($q) => $q->orderBy('id'))
                ->get();
        } else {
            $groupIds = QuestionGroup::query()
                ->where('part', $part)
                ->whereHas('questions', fn ($q) => $q
                    ->when($category, fn ($q) => $q->where('category', $category))
                    ->when($test, $inTest))
                ->when($test, fn ($q) => $q->orderBy('id'), fn ($q) => $q->inRandomOrder()->limit($request->integer('size', 3)))
                ->pluck('id');

            $questions = Question::query()
                ->with(['choices', 'group'])
                ->whereIn('question_group_id', $groupIds)
                ->orderBy('question_group_id')->orderBy('id')
                ->get();
        }

        return QuestionResource::collection($questions);
    }

    public function check(CheckAnswerRequest $request): JsonResponse
    {
        $question = Question::with(['choices', 'group'])->findOrFail($request->question_id);
        $correct = $question->answer === $request->selected;

        // Đã đăng nhập thì ghi lại để trang Tiến độ tính cả phần luyện tập (khách thì không lưu gì)
        $request->user('sanctum')?->practiceAnswers()->create([
            'question_id' => $question->id,
            'selected' => $request->selected,
            'is_correct' => $correct,
        ]);

        return response()->json([
            'correct' => $correct,
            'question' => new QuestionDetailResource($question),
        ]);
    }

    /**
     * Các câu của lời thoại để chép chính tả (Part 1, 2), dùng được cả khi chưa trả lời, giống bản gốc.
     * Chỉ trả chữ của từng câu: KHÔNG có đáp án, bản dịch hay lời giải. Bốn câu mô tả / ba câu đáp
     * tự chúng không cho biết câu nào đúng, nên quy tắc "không lộ đáp án khi đang làm" vẫn giữ.
     */
    public function dictation(Question $question, TranscriptService $transcripts): JsonResponse
    {
        abort_unless(in_array($question->part, [1, 2]) && $question->transcript, 404);

        return response()->json(['data' => ['lines' => $transcripts->lines($question->transcript)]]);
    }

    /**
     * Lời thoại Part 3, 4 theo lượt nói, cho các tab Chép chính tả, Đọc nhại, Xem lời thoại của một đoạn.
     * Lời thoại là bài nghe chứ không phải đáp án nên bản gốc cho xem trước khi nộp (kèm cảnh báo);
     * vẫn không trả bản dịch, đáp án hay lời giải.
     */
    public function dialogue(QuestionGroup $group, TranscriptService $transcripts): JsonResponse
    {
        abort_unless(in_array($group->part, [3, 4]) && $group->transcript, 404);

        return response()->json(['data' => ['lines' => $transcripts->dialogue($group->transcript)]]);
    }
}
