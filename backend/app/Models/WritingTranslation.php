<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WritingTranslation extends Model
{
    use HasFactory;

    public const LEVELS = ['A2' => 'Cơ bản · A2', 'B1' => 'Trung cấp · B1', 'B2' => 'Nâng cao · B2'];

    protected $fillable = ['slug', 'level', 'topic', 'vi', 'keywords', 'model_en', 'tip_vi', 'sort_order'];

    protected function casts(): array
    {
        return ['keywords' => 'array'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
