<?php

namespace Database\Seeders;

use App\Models\Topic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Nạp từ vựng từ database/data/vocabulary.json (trích từ bản clone) */
class VocabularySeeder extends Seeder
{
    public function run(): void
    {
        $topics = json_decode(file_get_contents(database_path('data/vocabulary.json')), true);

        DB::transaction(function () use ($topics) {
            foreach ($topics as $i => $data) {
                $topic = Topic::updateOrCreate(['slug' => $data['slug']], [
                    'name' => $data['name'],
                    'name_en' => $data['name_en'],
                    'sort_order' => $i,
                ]);

                $topic->words()->delete();
                // insert theo lô (chunk) nhanh hơn nhiều so với tạo từng dòng
                foreach (array_chunk($data['words'], 200) as $chunk) {
                    $now = now();
                    $topic->words()->insert(array_map(fn ($w) => [
                        'topic_id' => $topic->id,
                        'word' => $w['word'],
                        'ipa' => $w['ipa'],
                        'pos' => $w['pos'],
                        'meaning' => $w['meaning'],
                        'band' => $w['band'],
                        'example' => $w['example'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $chunk));
                }
            }
        });
    }
}
