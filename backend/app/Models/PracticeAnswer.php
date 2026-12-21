<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Một câu đã làm ở phần Luyện tập (không thuộc lượt thi nào) */
class PracticeAnswer extends Model
{
    public const UPDATED_AT = null; // chỉ ghi một lần, không sửa

    protected $fillable = ['user_id', 'question_id', 'selected', 'is_correct'];

    protected $casts = ['is_correct' => 'boolean', 'created_at' => 'datetime'];

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
