<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuestionRequest;
use App\Http\Resources\QuestionDetailResource;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** CRUD câu hỏi cho admin, có upload audio / ảnh */
class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $questions = Question::with(['choices', 'group'])
            ->when($request->part, fn ($q, $p) => $q->where('part', $p))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('stem', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return QuestionDetailResource::collection($questions);
    }

    public function store(QuestionRequest $request): JsonResponse
    {
        $question = DB::transaction(fn () => $this->save(new Question, $request));

        return (new QuestionDetailResource($question))->response()->setStatusCode(201);
    }

    public function show(Question $question): QuestionDetailResource
    {
        return new QuestionDetailResource($question->load('choices'));
    }

    public function update(QuestionRequest $request, Question $question): QuestionDetailResource
    {
        return new QuestionDetailResource(DB::transaction(fn () => $this->save($question, $request)));
    }

    public function destroy(Question $question): JsonResponse
    {
        Storage::disk('public')->delete(array_filter([$question->audio_path, $question->image_path]));
        $question->delete();

        return response()->json(null, 204);
    }

    private function save(Question $question, QuestionRequest $request): Question
    {
        $question->fill($request->safe()->except(['choices', 'audio', 'image']));

        // file mới thay file cũ
        foreach (['audio' => 'audio_path', 'image' => 'image_path'] as $input => $column) {
            if ($request->hasFile($input)) {
                if ($question->$column) {
                    Storage::disk('public')->delete($question->$column);
                }
                $question->$column = $request->file($input)->store("questions/$input", 'public');
            }
        }

        $question->save();
        $question->choices()->delete();
        $question->choices()->createMany($request->validated('choices'));

        return $question->load('choices');
    }
}
