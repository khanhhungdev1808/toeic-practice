<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TopicResource;
use App\Http\Resources\WordResource;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TopicController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user('sanctum');

        $topics = Topic::query()
            ->withCount('words')
            ->when($user, fn ($q) => $q->addSelect(['known_count' => DB::table('user_words')
                ->join('words', 'words.id', '=', 'user_words.word_id')
                ->whereColumn('words.topic_id', 'topics.id')
                ->where('user_words.user_id', $user->id)
                ->where('user_words.status', 'known')
                ->selectRaw('count(*)')]))
            ->orderBy('sort_order')
            ->get();

        return TopicResource::collection($topics);
    }

    /** Từ vựng của một chủ đề, kèm trạng thái học nếu đã đăng nhập */
    public function words(Request $request, Topic $topic)
    {
        $request->validate([
            'band' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:new,learning,known'],
        ]);
        $user = $request->user('sanctum');

        $words = $topic->words()
            ->when($request->band, fn ($q, $band) => $q->where('band', $band))
            ->when($user, fn ($q) => $q
                ->leftJoin('user_words', fn ($j) => $j->on('user_words.word_id', '=', 'words.id')
                    ->where('user_words.user_id', $user->id))
                ->select('words.*', 'user_words.status as my_status'))
            ->when($user && $request->status, function ($q) use ($request) {
                $request->status === 'new'
                    ? $q->whereNull('user_words.status')
                    : $q->where('user_words.status', $request->status);
            })
            ->orderBy('words.id')
            ->get();

        return WordResource::collection($words)->additional([
            'topic' => new TopicResource($topic),
        ]);
    }
}
