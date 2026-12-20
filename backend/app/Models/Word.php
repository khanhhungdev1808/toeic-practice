<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Word extends Model
{
    protected $fillable = ['topic_id', 'word', 'ipa', 'pos', 'meaning', 'band', 'example'];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }
}
