<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topic extends Model
{
    protected $fillable = ['slug', 'name', 'name_en', 'sort_order'];

    public function words(): HasMany
    {
        return $this->hasMany(Word::class);
    }
}
