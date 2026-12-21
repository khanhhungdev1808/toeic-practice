<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WritingTask extends Model
{
    use HasFactory;

    /**
     * Quy định theo từng dạng bài của đề thi TOEIC Writing (giống bảng cấu hình của trang gốc).
     * max_score: điểm tối đa MỖI câu/bài theo thang ETS.
     */
    public const TYPES = [
        'sentence' => ['label' => 'Viết câu theo tranh', 'questions' => 'Câu 1–5', 'minutes' => 8, 'max_score' => 3, 'min_words' => 3, 'target_words' => 10],
        'email' => ['label' => 'Trả lời email', 'questions' => 'Câu 6–7', 'minutes' => 10, 'max_score' => 4, 'min_words' => 30, 'target_words' => 120],
        'essay' => ['label' => 'Viết luận nêu ý kiến', 'questions' => 'Câu 8', 'minutes' => 30, 'max_score' => 5, 'min_words' => 80, 'target_words' => 300],
    ];

    protected $fillable = ['slug', 'type', 'title', 'level', 'focus', 'content', 'sample', 'sort_order'];

    protected function casts(): array
    {
        return ['content' => 'array', 'sample' => 'array'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function rules(): array
    {
        return self::TYPES[$this->type];
    }

    /** Điểm tối đa cả bài: viết câu có 5 câu x 3 điểm, email/luận chấm 1 lần */
    public function maxTotal(): int
    {
        $count = $this->type === 'sentence' ? count($this->content['items'] ?? []) : 1;

        return $this->rules()['max_score'] * max(1, $count);
    }
}
