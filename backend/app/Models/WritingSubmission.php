<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WritingSubmission extends Model
{
    protected $fillable = ['user_id', 'writing_task_id', 'answers', 'word_count', 'checks', 'duration_seconds', 'ai_score', 'ai_max', 'ai_feedback', 'graded_at'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'checks' => 'array', 'ai_feedback' => 'array', 'graded_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(WritingTask::class, 'writing_task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
