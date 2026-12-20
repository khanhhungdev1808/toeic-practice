<?php

namespace Database\Factories;

use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Question> */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'part' => 5,
            'category' => 'Từ loại',
            'level' => 550,
            'stem' => fake()->sentence().' ____ .',
            'answer' => fake()->randomElement(['A', 'B', 'C', 'D']),
            'explanation' => fake()->sentence(),
        ];
    }

    /** Tạo kèm 4 lựa chọn A-D */
    public function configure(): static
    {
        return $this->afterCreating(function (Question $q) {
            foreach (['A', 'B', 'C', 'D'] as $label) {
                $q->choices()->create(['label' => $label, 'text' => fake()->word()]);
            }
        });
    }

    public function listening(): static
    {
        return $this->state(['part' => 2, 'category' => 'Hỏi đáp']);
    }
}
