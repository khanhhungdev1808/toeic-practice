<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTip extends Model
{
    protected $fillable = ['user_id', 'question_id', 'saved', 'result'];

    protected function casts(): array
    {
        return ['saved' => 'boolean'];
    }
}
