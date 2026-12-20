<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'duration_minutes' => $this->duration_minutes,
            'is_published' => $this->is_published,
            'questions_count' => $this->whenCounted('questions'),
            'parts' => $this->when(isset($this->parts), fn () => $this->parts),
            // điểm cao nhất của người đang đăng nhập (nếu có)
            'best_score' => $this->when(isset($this->best_score), fn () => $this->best_score),
            'attempts_count' => $this->when(isset($this->my_attempts_count), fn () => $this->my_attempts_count),
            'in_progress' => $this->when(isset($this->in_progress), fn () => (bool) $this->in_progress),
        ];
    }
}
