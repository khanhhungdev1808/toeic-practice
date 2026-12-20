<?php

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Nạp ngân hàng câu Part 5 từ database/data/part5_questions.json */
class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $items = json_decode(file_get_contents(database_path('data/part5_questions.json')), true);

        DB::transaction(function () use ($items) {
            foreach ($items as $data) {
                $question = Question::updateOrCreate(['code' => $data['code']], [
                    'part' => $data['part'],
                    'category' => $data['category'],
                    'level' => $data['level'],
                    'stem' => $data['stem'],
                    'answer' => $data['answer'],
                    'translation' => $data['translation'],
                    'explanation' => $data['explanation'],
                    'tip' => $data['tip'],
                    'vocabulary' => $data['vocabulary'],
                ]);

                $question->choices()->delete();
                $question->choices()->createMany($data['choices']);
            }
        });
    }
}
