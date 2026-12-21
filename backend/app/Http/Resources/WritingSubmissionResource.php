<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WritingSubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'task' => $this->whenLoaded('task', fn () => ['slug' => $this->task->slug, 'type' => $this->task->type, 'title' => $this->task->title]),
            'answers' => $this->answers,
            'word_count' => $this->word_count,
            'checks' => $this->checks,
            'duration_seconds' => $this->duration_seconds,
            'ai_score' => $this->ai_score,
            'ai_max' => $this->ai_max,
            'ai_feedback' => $this->ai_feedback,
            'graded_at' => $this->graded_at,
            'created_at' => $this->created_at,
        ];
    }
}
