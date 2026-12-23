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

    /**
     * Những chỗ còn thiếu khiến câu hỏi hiển thị hỏng hoặc khó học, cho admin rà soát.
     * Audio, ảnh, đoạn văn có thể nằm ở câu hoặc ở nhóm dùng chung nên phải xét cả hai.
     *
     * @return list<string>
     */
    public function issues(): array
    {
        $has = fn (string $field) => filled($this->$field) || filled($this->group?->$field);

        return array_values(array_filter([
            $this->isListening() && ! $has('audio_path') ? 'Thiếu audio' : null,
            $this->part === 1 && ! $has('image_path') ? 'Thiếu ảnh' : null,
            in_array($this->part, [6, 7], true) && ! $has('passage') && ! $has('image_path') ? 'Thiếu đoạn văn' : null,
            blank($this->explanation) && blank($this->translation) ? 'Thiếu lời giải' : null,
        ]));
    }

    public function isListening(): bool
    {
        return in_array($this->part, self::LISTENING_PARTS, true);
    }
}
