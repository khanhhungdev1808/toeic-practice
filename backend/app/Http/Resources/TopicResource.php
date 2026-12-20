<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TopicResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'name_en' => $this->name_en,
            'words_count' => $this->whenCounted('words'),
            'known_count' => $this->when(isset($this->known_count), fn () => (int) $this->known_count),
        ];
    }
}
