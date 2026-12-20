<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateWordStatusRequest;
use App\Models\Word;
use Illuminate\Http\JsonResponse;

/** Lưu trạng thái flashcard: "đang học" hoặc "đã thuộc" */
class WordProgressController extends Controller
{
    public function update(UpdateWordStatusRequest $request, Word $word): JsonResponse
    {
        $user = $request->user();
        $current = $user->words()->where('word_id', $word->id)->first();

        $user->words()->syncWithoutDetaching([
            $word->id => [
                'status' => $request->status,
                'review_count' => ($current?->pivot->review_count ?? 0) + 1,
                'last_reviewed_at' => now(),
            ],
        ]);

        return response()->json(['word_id' => $word->id, 'status' => $request->status]);
    }

    public function destroy(Word $word): JsonResponse
    {
        request()->user()->words()->detach($word->id);

        return response()->json(['word_id' => $word->id, 'status' => null]);
    }
}
