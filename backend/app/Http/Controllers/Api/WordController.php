<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WordResource;
use App\Models\Topic;
use App\Models\User;
use App\Models\Word;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Tra từ, lấy từ ngẫu nhiên cho trò chơi, và tạo phiên ôn flashcard */
class WordController extends Controller
{
    /** Thư viện từ: tìm theo từ hoặc nghĩa, lọc theo chủ đề / trạng thái, có phân trang */
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'topic' => ['nullable', 'string', 'exists:topics,slug'],
            'band' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:new,learning,known'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);
        $user = $request->user('sanctum');

        $words = $this->baseQuery($user)
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('words.word', 'like', "$s%")->orWhere('words.meaning', 'like', "%$s%")))
            ->when($request->topic, fn ($q, $slug) => $q->where('words.topic_id', Topic::where('slug', $slug)->value('id')))
            ->when($request->band, fn ($q, $band) => $q->where('words.band', $band))
            ->when($user && $request->status, fn ($q) => $request->status === 'new'
                ? $q->whereNull('user_words.status')
                : $q->where('user_words.status', $request->status))
            ->orderBy('words.word')
            ->paginate($request->integer('per_page', 30));

        return WordResource::collection($words);
    }

    /** Từ ngẫu nhiên cho Quiz / Bắn từ (nghĩa của các từ khác dùng làm đáp án nhiễu) */
    public function random(Request $request)
    {
        $request->validate([
            'topic' => ['nullable', 'string', 'exists:topics,slug'],
            'limit' => ['nullable', 'integer', 'between:4,100'],
        ]);

        $words = $this->baseQuery($request->user('sanctum'))
            ->when($request->topic, fn ($q, $slug) => $q->where('words.topic_id', Topic::where('slug', $slug)->value('id')))
            ->inRandomOrder()
            ->limit($request->integer('limit', 40))
            ->get();

        return WordResource::collection($words);
    }

    /**
     * Phiên flashcard: ưu tiên từ "đang học" đã lâu chưa ôn (cần ôn),
     * còn chỗ thì bù bằng từ mới. Khách chưa đăng nhập chỉ nhận từ mới.
     */
    public function session(Request $request)
    {
        $request->validate(['limit' => ['nullable', 'integer', 'between:1,50']]);
        $limit = $request->integer('limit', 10);
        $user = $request->user('sanctum');

        $review = collect();
        if ($user) {
            // Từ đến hạn ôn theo lịch Leitner (cả từ "đã thuộc" ở hộp 5 khi tới hạn), hạn sớm nhất trước
            $review = $this->baseQuery($user)
                ->whereNotNull('user_words.status')
                ->where('user_words.next_review_at', '<=', now())
                ->orderBy('user_words.next_review_at')
                ->limit($limit)
                ->get();
        }

        $new = $this->baseQuery($user)
            ->when($user, fn ($q) => $q->whereNull('user_words.status'))
            ->inRandomOrder()
            ->limit($limit - $review->count())
            ->get();

        return WordResource::collection($review->concat($new))->additional([
            'meta' => ['review' => $review->count(), 'new' => $new->count()],
        ]);
    }

    /**
     * Tra cùng lúc nhiều từ trong kho (không phân biệt hoa thường), dùng cho "Ôn từ trong bài" ở Part 7:
     * màn đọc gửi các từ trong đoạn văn, chỉ những từ có trong kho mới được che để người học có thể lưu vào sổ từ.
     */
    public function lookup(Request $request)
    {
        $request->validate([
            'words' => ['required', 'array', 'max:300'],
            'words.*' => ['string', 'max:40'],
        ]);
        $list = collect($request->input('words'))->map(fn ($w) => mb_strtolower(trim($w)))->filter()->unique()->values();

        $words = $this->baseQuery($request->user('sanctum'))
            ->whereIn(DB::raw('lower(words.word)'), $list)
            ->get();

        return WordResource::collection($words);
    }

    /** Truy vấn chung: kèm tên chủ đề, và trạng thái học nếu đã đăng nhập */
    private function baseQuery(?User $user): Builder
    {
        return Word::query()
            ->with('topic:id,slug,name')
            ->when($user, fn ($q) => $q
                ->leftJoin('user_words', fn ($j) => $j->on('user_words.word_id', '=', 'words.id')
                    ->where('user_words.user_id', $user->id))
                ->select('words.*', 'user_words.status as my_status', 'user_words.box as my_box', 'user_words.next_review_at as my_next_review'));
    }
}
