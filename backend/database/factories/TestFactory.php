<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\Test;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Test> */
class TestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(3),
            'title' => 'Đề '.fake()->numberBetween(1, 99),
            'duration_minutes' => 15,
            'is_published' => true,
        ];
    }

    /** Gắn $count câu hỏi Part 5 vào đề */
    public function withQuestions(int $count = 4): static
    {
        return $this->afterCreating(function (Test $test) use ($count) {
            Question::factory($count)->create()->each(
                fn ($q, $i) => $test->questions()->attach($q->id, ['position' => $i + 1])
            );
        });
    }
}
