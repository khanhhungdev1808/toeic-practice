<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'target_score' => $this->target_score,
            'daily_minutes' => $this->daily_minutes ?? 30,
            'exam_date' => $this->exam_date?->format('Y-m-d'),
            'created_at' => $this->created_at,
        ];
    }
}
