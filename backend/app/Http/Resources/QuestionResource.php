<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** Câu hỏi KHÔNG kèm đáp án: dùng khi đang làm bài */
class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'part' => $this->part,
            'category' => $this->category,
            'level' => $this->level,
            'passage' => $this->passage,
            'audio_url' => $this->audio_path ? Storage::disk('public')->url($this->audio_path) : null,
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
            'stem' => $this->stem,
            'choices' => $this->whenLoaded('choices', fn () => $this->choices->map(fn ($c) => [
                'label' => $c->label,
                'text' => $c->text,
            ])),
        ];
    }
}
