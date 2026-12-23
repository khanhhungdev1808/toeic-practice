<?php

namespace App\Http\Controllers\Api;

use App\Contracts\WritingGrader;
use App\Exceptions\WritingGraderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\WritingAnswerRequest;
use App\Http\Resources\WritingSubmissionResource;
use App\Http\Resources\WritingTaskResource;
use App\Models\WritingSubmission;
use App\Models\WritingTask;
use App\Models\WritingTranslation;
use App\Services\WritingCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Luyện Viết: danh sách đề, kiểm tra nhanh (khách), nộp bài và chấm bằng AI (cần đăng nhập) */
class WritingController extends Controller
{
    public function __construct(private WritingCheckService $checker) {}

    /** GET /writing/tasks — danh sách đề gọn để hiện lưới thẻ, kèm quy định từng dạng */
    public function index(Request $request): JsonResponse
    {
        // Route công khai nhưng nếu có token thì kèm điểm AI gần nhất của từng đề (giống thẻ đề trang gốc)
        $user = $request->user('sanctum');
        $last = $user
            ? $user->writingSubmissions()->whereNotNull('graded_at')->latest('graded_at')->get()->unique('writing_task_id')->keyBy('writing_task_id')
            : collect();

        $tasks = WritingTask::orderBy('type')->orderBy('sort_order')->get()->map(fn (WritingTask $t) => [
            'slug' => $t->slug,
            'type' => $t->type,
            'title' => $t->title,
            'level' => $t->level,
            'focus' => $t->focus,
            // dòng xem trước: tiêu đề email / câu hỏi luận
            'preview' => match ($t->type) {
                'email' => 'Subject: '.($t->content['email']['subject'] ?? ''),
                'essay' => $t->content['question'] ?? '',
                default => null,
            },
            'thumbs' => $t->type === 'sentence'
                ? collect($t->content['items'] ?? [])->take(3)->map(fn ($i) => WritingTaskResource::url($i['image_path'] ?? null))->filter()->values()
                : [],
            'last' => ($l = $last->get($t->id)) ? ['score' => $l->ai_score, 'max' => $l->ai_max, 'at' => $l->graded_at] : null,
        ]);

        return response()->json([
            'data' => $tasks,
            'meta' => ['types' => WritingTask::TYPES, 'ai_enabled' => (bool) config('services.anthropic.key')],
        ]);
    }

    public function show(WritingTask $task): WritingTaskResource
    {
        return new WritingTaskResource($task);
    }

    /** POST /writing/tasks/{task}/check — không lưu, ai cũng dùng được: kiểm tra tự động + bài mẫu */
    public function check(WritingAnswerRequest $request, WritingTask $task): JsonResponse
    {
        return response()->json([
            'checks' => $this->checker->check($task, $request->answers),
            'sample' => $task->sample,
        ]);
    }

    /** POST /writing/tasks/{task}/submissions — lưu bài làm của người đăng nhập */
    public function store(WritingAnswerRequest $request, WritingTask $task): JsonResponse
    {
        $checks = $this->checker->check($task, $request->answers);
        $submission = $request->user()->writingSubmissions()->create([
            'writing_task_id' => $task->id,
            'answers' => array_values($request->answers),
            'word_count' => $checks['word_count'],
            'checks' => $checks,
            'duration_seconds' => $request->duration_seconds,
        ]);

        return (new WritingSubmissionResource($submission))
            ->additional(['sample' => $task->sample])
            ->response()->setStatusCode(201);
    }

    /** POST /writing/submissions/{submission}/grade — chấm bằng AI rồi lưu kết quả */
    public function grade(Request $request, WritingSubmission $submission, WritingGrader $grader): JsonResponse
    {
        abort_unless($submission->user_id === $request->user()->id, 404);

        // Đếm bằng cache chứ không đếm bài đã chấm, vì chấm lại cùng một bài vẫn tốn tiền
        $key = "ai-grade:{$request->user()->id}";
        abort_if(RateLimiter::tooManyAttempts($key, config('toeic.ai_daily_limit')), 429, 'Bạn đã hết lượt AI chấm trong 24 giờ. Hãy thử lại sau.');
        RateLimiter::hit($key, 86400);

        try {
            $result = $grader->grade($submission->task, $submission->answers);
        } catch (WritingGraderException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        $submission->update([
            'ai_score' => $result['score'],
            'ai_max' => $result['max'],
            'ai_feedback' => $result,
            'graded_at' => now(),
        ]);

        return (new WritingSubmissionResource($submission->load('task')))->response();
    }

    /** GET /writing/submissions — lịch sử bài viết của tôi */
    public function submissions(Request $request)
    {
        return WritingSubmissionResource::collection(
            $request->user()->writingSubmissions()->with('task')->latest()->paginate(20)
        );
    }

    public function submission(Request $request, WritingSubmission $submission): JsonResponse
    {
        abort_unless($submission->user_id === $request->user()->id, 404);

        return (new WritingSubmissionResource($submission->load('task')))
            ->additional(['sample' => $submission->task->sample])->response();
    }

    /** GET /writing/translations — câu dịch theo cấp độ, KHÔNG kèm câu mẫu */
    public function translations(): JsonResponse
    {
        $rows = WritingTranslation::orderBy('level')->orderBy('sort_order')->get()
            ->map(fn (WritingTranslation $t) => $t->only(['slug', 'level', 'topic', 'vi', 'keywords']));

        return response()->json(['data' => $rows, 'meta' => ['levels' => WritingTranslation::LEVELS]]);
    }

    /** POST /writing/translations/{translation}/check — đối chiếu câu dịch, trả câu mẫu + mẹo */
    public function checkTranslation(Request $request, WritingTranslation $translation): JsonResponse
    {
        $data = $request->validate(['answer' => ['required', 'string', 'max:1000']]);

        return response()->json(
            $this->checker->translation($translation->keywords, $translation->model_en, $data['answer'])
            + ['model_en' => $translation->model_en, 'tip_vi' => $translation->tip_vi]
        );
    }
}
