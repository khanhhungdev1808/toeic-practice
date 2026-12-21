<?php

namespace Database\Factories;

use App\Models\WritingTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WritingTranslation> */
class WritingTranslationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => 'tr-'.$this->faker->unique()->numberBetween(1, 99999),
            'level' => 'A2',
            'topic' => 'Lịch họp',
            'vi' => 'Cuộc họp sẽ bắt đầu lúc 9 giờ sáng mai.',
            'keywords' => ['meeting', 'start'],
            'model_en' => 'The meeting will start at 9:00 A.M. tomorrow.',
            'tip_vi' => 'Giờ cụ thể đi với "at".',
        ];
    }
}
