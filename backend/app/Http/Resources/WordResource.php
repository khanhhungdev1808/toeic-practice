<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'word' => $this->word,
            'ipa' => $this->ipa,
            'pos' => $this->pos,
            'meaning' => $this->meaning,
            'band' => $this->band,
            'example' => $this->example,
            'topic' => $this->whenLoaded('topic', fn () => ['slug' => $this->topic->slug, 'name' => $this->topic->name]),
            // trạng thái học của người đang đăng nhập: null | learning | known
            'status' => $this->when(array_key_exists('my_status', $this->getAttributes()), fn () => $this->my_status),
            // hộp Leitner (1-5) và hạn ôn kế tiếp; null nếu chưa học từ này
            'box' => $this->when(array_key_exists('my_box', $this->getAttributes()), fn () => $this->my_box === null ? null : (int) $this->my_box),
            'next_review_at' => $this->when(array_key_exists('my_next_review', $this->getAttributes()), fn () => $this->my_next_review),
        ];
    }
}
