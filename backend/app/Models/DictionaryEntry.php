<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DictionaryEntry extends Model
{
    public $timestamps = false;

    protected $fillable = ['word', 'ipa', 'senses'];

    protected function casts(): array
    {
        return ['senses' => 'array'];
    }
}
