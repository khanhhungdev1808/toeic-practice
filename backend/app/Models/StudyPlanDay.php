<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyPlanDay extends Model
{
    public $timestamps = false;

    protected $fillable = ['study_plan_id', 'date', 'tasks'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'tasks' => 'array'];
    }
}
