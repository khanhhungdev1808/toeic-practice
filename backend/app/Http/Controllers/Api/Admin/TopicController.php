<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportWordsRequest;
use App\Http\Requests\TopicRequest;
use App\Http\Resources\TopicResource;
use App\Models\Topic;
use App\Services\WordImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class TopicController extends Controller
{
    public function store(TopicRequest $request): JsonResponse
    {
        // slug dùng trên đường dẫn: sinh từ tên, trùng thì thêm số
        $base = Str::slug($request->validated('name')) ?: 'chu-de';
        for ($slug = $base, $n = 2; Topic::where('slug', $slug)->exists(); $n++) {
            $slug = "$base-$n";
        }

        $topic = Topic::create($request->validated() + ['slug' => $slug, 'sort_order' => Topic::max('sort_order') + 1]);

        return (new TopicResource($topic))->response()->setStatusCode(201);
    }

    /** Đổi tên không đổi slug, để link cũ vẫn chạy */
    public function update(TopicRequest $request, Topic $topic): TopicResource
    {
        $topic->update($request->validated());

        return new TopicResource($topic);
    }

    public function destroy(Topic $topic): JsonResponse
    {
        $topic->delete();

        return response()->json(null, 204);
    }

    public function import(ImportWordsRequest $request, Topic $topic, WordImportService $importer): JsonResponse
    {
        return response()->json(['data' => $importer->import($topic, $request->file('file')->getRealPath())]);
    }
}
