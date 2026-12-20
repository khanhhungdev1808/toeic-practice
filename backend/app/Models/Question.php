<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasFactory;

    /** Part 1-4 là Listening, Part 5-7 là Reading */
    public const LISTENING_PARTS = [1, 2, 3, 4];

    protected $fillable = [
        'question_group_id', 'code', 'part', 'category', 'level', 'passage', 'transcript', 'audio_path', 'image_path',
        'stem', 'answer', 'translation', 'explanation', 'tip', 'vocabulary',
    ];

    /** Nhóm câu (đoạn hội thoại / đoạn văn dùng chung), null nếu là câu lẻ */
    public function group(): BelongsTo
    {
        return $this->belongsTo(QuestionGroup::class, 'question_group_id');
    }

    public function choices(): HasMany
    {
        return $this->hasMany(Choice::class)->orderBy('label');
    }

    public function tests(): BelongsToMany
    {
        return $this->belongsToMany(Test::class)->withPivot('position');
    }

    public function isListening(): bool
    {
        return in_array($this->part, self::LISTENING_PARTS, true);
    }
}
