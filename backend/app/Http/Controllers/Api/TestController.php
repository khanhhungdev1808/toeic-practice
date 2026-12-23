<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TestResource;
use App\Models\Test;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user('sanctum'); // có thể null nếu chưa đăng nhập

        $tests = Test::query()
            ->where('is_published', true)
            ->withCount('questions')
            ->when($user, fn ($q) => $q
                ->withMax(['attempts as best_score' => fn ($a) => $a->where('user_id', $user->id)->where('section', 'full')], 'total_score')
                ->withCount(['attempts as my_attempts_count' => fn ($a) => $a->where('user_id', $user->id)->where('section', 'full')->whereNotNull('submitted_at')])
                // còn lượt làm dở (chưa nộp, còn giờ) thì hiện nút "Làm tiếp"
                ->withExists(['attempts as in_progress' => fn ($a) => $a->where('user_id', $user->id)->where('section', 'full')
                    ->whereNull('submitted_at')->where('deadline_at', '>', now())]))
            ->orderBy('id')
            ->get();

        // Số câu theo Part của mọi đề chỉ trong 1 truy vấn (tránh N+1), để hiện nút P1–P7 ở từng đề
        $parts = DB::table('question_test')
            ->join('questions', 'questions.id', '=', 'question_test.question_id')
            ->selectRaw('question_test.test_id, questions.part, count(*) as total')
            ->groupBy('question_test.test_id', 'questions.part')
            ->get()
            ->groupBy('test_id');
        $tests->each(fn ($t) => $t->parts = ($parts[$t->id] ?? collect())->pluck('total', 'part'));

        return TestResource::collection($tests);
    }

    public function show(Test $test): TestResource
    {
        abort_unless($test->is_published, 404);

        $test->loadCount('questions');
        // số câu theo từng Part, ví dụ {"5": 30}.
        // reorder() bỏ ORDER BY position có sẵn trong quan hệ, vì MySQL (only_full_group_by)
        // không cho ORDER BY cột không nằm trong GROUP BY.
        $test->parts = $test->questions()->reorder()->selectRaw('part, count(*) as total')
            ->groupBy('part')->pluck('total', 'part');

        return new TestResource($test);
    }
}
