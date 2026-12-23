<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttemptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'section' => $this->section ?? 'full',
            'test' => new TestResource($this->whenLoaded('test')),
            'started_at' => $this->started_at,
            'deadline_at' => $this->deadline_at,
            'submitted_at' => $this->submitted_at,
            'total_questions' => $this->total_questions,
            'correct_count' => $this->correct_count,
            'answered_count' => $this->answered_count,
            'listening_correct' => $this->listening_correct,
            'reading_correct' => $this->reading_correct,
            'listening_score' => $this->listening_score,
            'reading_score' => $this->reading_score,
            'total_score' => $this->total_score,
        ];
    }
}
