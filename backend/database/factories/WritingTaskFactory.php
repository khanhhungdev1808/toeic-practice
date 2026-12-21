<?php

namespace Database\Factories;

use App\Models\WritingTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WritingTask> */
class WritingTaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => 'essay-'.$this->faker->unique()->numberBetween(1, 99999),
            'type' => 'essay',
            'title' => 'Làm việc ở nhà',
            'level' => 'Chuẩn thi',
            'content' => ['question' => 'Do you agree that working from home is better?', 'vietnamese' => null, 'hints' => ['Tiết kiệm thời gian'], 'phrases' => [['en' => 'save time', 'vi' => 'tiết kiệm thời gian']]],
            'sample' => ['model' => 'I agree because...'],
        ];
    }

    public function sentence(): static
    {
        return $this->state(fn () => [
            'slug' => 'sentence-'.$this->faker->unique()->numberBetween(1, 99999),
            'type' => 'sentence',
            'content' => ['items' => [
                ['image_path' => 'writing/picture-01.jpg', 'words' => [['text' => 'woman', 'forms' => ['woman', 'women']], ['text' => 'read', 'forms' => ['read', 'reads', 'reading']]]],
                ['image_path' => null, 'words' => [['text' => 'table', 'forms' => ['table', 'tables']], ['text' => 'on', 'forms' => ['on']]]],
            ]],
            'sample' => ['items' => [
                ['tip' => 'Dùng thì hiện tại tiếp diễn.', 'models' => ['A woman is reading a book.']],
                ['tip' => null, 'models' => ['The cups are on the table.']],
            ]],
        ]);
    }

    public function email(): static
    {
        return $this->state(fn () => [
            'slug' => 'email-'.$this->faker->unique()->numberBetween(1, 99999),
            'type' => 'email',
            'content' => ['email' => ['from' => 'a@x.com', 'to' => 'b@x.com', 'subject' => 'Meeting', 'body' => 'Please reply.'], 'directions' => null],
            'sample' => ['model' => 'Dear ...'],
        ]);
    }
}
