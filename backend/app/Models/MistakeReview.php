<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MistakeReview extends Model
{
    protected $fillable = ['user_id', 'question_id', 'box', 'wrong_count', 'last_wrong_at', 'last_reviewed_at', 'next_review_at', 'mastered_at', 'bookmarked_at'];

    protected function casts(): array
    {
        return ['last_wrong_at' => 'datetime', 'last_reviewed_at' => 'datetime', 'next_review_at' => 'datetime', 'mastered_at' => 'datetime', 'bookmarked_at' => 'datetime'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
