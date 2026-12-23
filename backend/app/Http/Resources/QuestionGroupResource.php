<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** Nhóm câu cho admin: đủ mọi trường kể cả khi rỗng, kèm danh sách câu trong nhóm */
class QuestionGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $url = fn (?string $path) => $path ? Storage::disk('public')->url($path) : null;

        return [
            'id' => $this->id,
            'part' => $this->part,
            'passage' => $this->passage,
            'transcript' => $this->transcript,
            'translation' => $this->translation,
            'audio_url' => $url($this->audio_path),
            'image_url' => $url($this->image_path),
            'questions' => $this->questions()->orderBy('id')->get(['id', 'code']),
        ];
    }
}
