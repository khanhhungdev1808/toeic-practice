<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\WordRequest;
use App\Http\Resources\AdminWordResource;
use App\Models\Word;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WordController extends Controller
{
    public function index(Request $request)
    {
        return AdminWordResource::collection(Word::query()
            ->when($request->topic_id, fn ($q, $t) => $q->where('topic_id', $t))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where('word', 'like', "%$s%")->orWhere('meaning', 'like', "%$s%")))
            ->orderByDesc('id')
            ->paginate(20));
    }

    public function store(WordRequest $request): JsonResponse
    {
        return (new AdminWordResource(Word::create($request->validated())))->response()->setStatusCode(201);
    }

    public function update(WordRequest $request, Word $word): AdminWordResource
    {
        $word->update($request->validated());

        return new AdminWordResource($word);
    }

    public function destroy(Word $word): JsonResponse
    {
        $word->delete();

        return response()->json(null, 204);
    }
}
