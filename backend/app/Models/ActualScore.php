<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActualScore extends Model
{
    protected $fillable = ['user_id', 'exam_date', 'total_score', 'listening_score', 'reading_score', 'predicted_score'];

    protected function casts(): array
    {
        return ['exam_date' => 'date'];
    }

    /** Lệch giữa điểm thật và dự đoán (dương: thi thật cao hơn dự đoán) */
    public function difference(): ?int
    {
        return $this->predicted_score === null ? null : $this->total_score - $this->predicted_score;
    }
}
