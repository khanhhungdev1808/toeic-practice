<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudyPlan extends Model
{
    protected $fillable = ['user_id', 'start_date', 'current_score', 'days_per_week', 'priority_parts'];

    protected function casts(): array
    {
        return ['start_date' => 'immutable_date', 'priority_parts' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(StudyPlanDay::class);
    }
}
