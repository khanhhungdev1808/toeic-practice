<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** Câu hỏi KHÔNG kèm đáp án, transcript, lời giải: dùng khi đang làm bài */
class QuestionResource extends JsonResource
{
    /** Có trả lời giải (đáp án, transcript, dịch) hay không. Lớp con bật lên. */
    protected bool $withSolution = false;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'part' => $this->part,
            'category' => $this->category,
            'level' => $this->level,
            'passage' => $this->passage,
            'audio_url' => self::url($this->audio_path),
            'image_url' => self::url($this->image_path),
            'stem' => $this->stem,
            'choices' => $this->whenLoaded('choices', fn () => $this->choices->map(fn ($c) => [
                'label' => $c->label,
                'text' => $c->text,
            ])),
            'group' => $this->whenLoaded('group', fn () => $this->group ? array_filter([
                'id' => $this->group->id,
                'part' => $this->group->part,
                'passage' => $this->group->passage,
                'audio_url' => self::url($this->group->audio_path),
                'image_url' => self::url($this->group->image_path),
                // chỉ có khi xem lại bài
                'transcript' => $this->withSolution ? $this->group->transcript : null,
                'translation' => $this->withSolution ? $this->group->translation : null,
            ], fn ($v) => $v !== null) : null),
        ];
    }

    protected static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
