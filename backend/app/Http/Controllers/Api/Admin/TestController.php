<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TestRequest;
use App\Http\Resources\QuestionSummaryResource;
use App\Http\Resources\TestResource;
use App\Models\Test;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** CRUD đề thi cho admin: chọn câu hỏi và thứ tự câu */
class TestController extends Controller
{
    public function index()
    {
        return TestResource::collection(Test::withCount('questions')->latest('id')->get());
    }

    public function store(TestRequest $request): JsonResponse
    {
        $test = DB::transaction(fn () => $this->save(new Test, $request));

        return (new TestResource($test))->response()->setStatusCode(201);
    }

    public function show(Test $test): JsonResponse
    {
        return response()->json([
            'data' => (new TestResource($test->loadCount('questions')))->resolve() + [
                'question_ids' => $test->questions()->pluck('questions.id'),
                'questions' => QuestionSummaryResource::collection($test->questions()->with('group')->get())->resolve(),
                // đổi danh sách câu sẽ ảnh hưởng việc xem lại các bài đã làm, giao diện cần cảnh báo
                'attempts_count' => $test->attempts()->count(),
            ],
        ]);
    }

    public function update(TestRequest $request, Test $test): TestResource
    {
        return new TestResource(DB::transaction(fn () => $this->save($test, $request)));
    }

    public function destroy(Test $test): JsonResponse
    {
        $test->delete();

        return response()->json(null, 204);
    }

    private function save(Test $test, TestRequest $request): Test
    {
        $test->fill($request->safe()->except('question_ids'))->save();

        // vị trí câu trong đề = thứ tự trong mảng question_ids
        $test->questions()->sync(collect($request->validated('question_ids'))
            ->values()->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i + 1]])->all());

        return $test->loadCount('questions');
    }
}
