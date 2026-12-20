<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\Test;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Chưa có dữ liệu đề Full 200 câu (cần file nghe, đoạn văn Part 6-7),
 * nên tạm ghép ngân hàng Part 5 thành các đề luyện 30 câu / 15 phút.
 * Khi có đề Full, admin nhập qua trang quản trị.
 */
class TestSeeder extends Seeder
{
    private const PER_TEST = 30;

    public function run(): void
    {
        $ids = Question::where('part', 5)->orderBy('code')->pluck('id');

        DB::transaction(function () use ($ids) {
            foreach ($ids->chunk(self::PER_TEST) as $i => $chunk) {
                if ($chunk->count() < self::PER_TEST) {
                    break; // bỏ phần lẻ không đủ một đề
                }
                $n = $i + 1;
                $test = Test::updateOrCreate(['slug' => "part5-de-$n"], [
                    'title' => "Part 5 – Đề luyện $n",
                    'description' => '30 câu hoàn thành câu (Incomplete Sentences), làm trong 15 phút như phòng thi.',
                    'duration_minutes' => 15,
                    'is_published' => true,
                ]);

                $test->questions()->sync(
                    $chunk->values()->mapWithKeys(fn ($id, $pos) => [$id => ['position' => $pos + 1]])->all()
                );
            }
        });
    }
}
