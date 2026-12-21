<?php

namespace App\Console\Commands;

use App\Models\WritingTask;
use App\Models\WritingTranslation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Nhập đề Luyện viết từ thư mục riêng (gitignore), giống toeic:import-test.
 *
 * Cấu trúc thư mục:
 *   writing.json   — mảng đề theo dạng của trang gốc: sentence / email / essay
 *   translate.json — (tuỳ chọn) câu dịch Việt → Anh: id, level, topic, vi, keywords, modelEn, tipVi
 *   images/*.jpg   — tranh cho dạng Viết câu (tên file khớp "image" trong JSON)
 *
 * Vì sao tách đề (content) và bài mẫu (sample): API chỉ trả bài mẫu sau khi người học đã viết.
 */
class ImportWritingCommand extends Command
{
    protected $signature = 'toeic:import-writing {path=database/private-data/writing} {--dry-run : Chỉ kiểm tra, không ghi DB}';

    protected $description = 'Nhập đề Luyện viết (viết câu theo tranh, email, bài luận) từ writing.json';

    public function handle(): int
    {
        $dir = base_path($this->argument('path'));
        $file = $dir.'/writing.json';
        if (! File::exists($file)) {
            $this->error("Không thấy $file");

            return self::FAILURE;
        }

        $rows = json_decode(File::get($file), true);
        if (! is_array($rows)) {
            $this->error('writing.json không phải JSON hợp lệ');

            return self::FAILURE;
        }

        $tasks = [];
        foreach (array_values($rows) as $i => $row) {
            $type = $row['type'] ?? null;
            if (! isset(WritingTask::TYPES[$type]) || empty($row['id'])) {
                $this->warn('Bỏ qua mục #'.$i.': thiếu id hoặc type không hợp lệ');

                continue;
            }
            $tasks[] = $this->map($row, $i, $dir);
        }

        $translations = [];
        if (File::exists($dir.'/translate.json')) {
            foreach (json_decode(File::get($dir.'/translate.json'), true) ?? [] as $i => $t) {
                if (empty($t['id']) || ! isset(WritingTranslation::LEVELS[$t['level'] ?? ''])) {
                    continue;
                }
                $translations[] = [
                    'slug' => $t['id'], 'level' => $t['level'], 'topic' => $t['topic'] ?? '', 'vi' => $t['vi'],
                    'keywords' => $t['keywords'] ?? [], 'model_en' => $t['modelEn'], 'tip_vi' => $t['tipVi'] ?? null, 'sort_order' => $i,
                ];
            }
        }

        $this->table(['Dạng', 'Số đề'], collect($tasks)->countBy('type')->map(fn ($n, $t) => [$t, $n])->values()->push(['translate', count($translations)]));

        if ($this->option('dry-run')) {
            $this->info('Chạy thử: không ghi gì.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($tasks, $translations) {
            foreach ($tasks as $t) {
                WritingTask::updateOrCreate(['slug' => $t['slug']], $t);
            }
            foreach ($translations as $t) {
                WritingTranslation::updateOrCreate(['slug' => $t['slug']], $t);
            }
        });

        $this->info('Đã nhập '.count($tasks).' đề Viết và '.count($translations).' câu dịch.');

        return self::SUCCESS;
    }

    /** Chuyển một đề từ dạng gốc sang (content, sample) */
    private function map(array $row, int $order, string $dir): array
    {
        $base = [
            'slug' => $row['id'],
            'type' => $row['type'],
            'title' => $row['title'] ?? $row['id'],
            'level' => $row['level'] ?? null,
            'focus' => $row['focus'] ?? null,
            'sort_order' => $order,
        ];

        return $base + match ($row['type']) {
            'sentence' => [
                'content' => ['items' => array_map(fn ($it) => [
                    'image_path' => $this->copyImage($it['image'] ?? null, $dir),
                    'description' => $it['imageDescription'] ?? null,
                    // giữ các dạng biến thể (forms) để kiểm tra "đã dùng đủ từ" khi chia thì/số nhiều
                    'words' => array_map(fn ($w) => is_string($w) ? ['text' => $w, 'forms' => [$w]] : $w, $it['words'] ?? []),
                ], $row['items'] ?? [])],
                'sample' => ['items' => array_map(fn ($it) => [
                    'tip' => $it['tip'] ?? null,
                    'models' => $it['models'] ?? [],
                ], $row['items'] ?? [])],
            ],
            // Nghĩa tiếng Việt, gợi ý ý tưởng, cụm từ là trợ giúp TRƯỚC khi viết (trang gốc có nút mở),
            // nên nằm trong content; chỉ bài mẫu (model) mới giấu tới lúc nộp.
            'email' => [
                'content' => [
                    'email' => $row['email'] ?? [],
                    'directions' => $row['directions'] ?? null,
                    'requirements' => $row['requirements'] ?? [],
                ] + $this->helps($row),
                'sample' => ['model' => $row['model'] ?? null],
            ],
            'essay' => [
                'content' => ['question' => $row['question'] ?? ''] + $this->helps($row),
                'sample' => ['model' => $row['model'] ?? null],
            ],
        };
    }

    private function helps(array $row): array
    {
        return [
            'vietnamese' => $row['vietnamese'] ?? null,
            'hints' => $row['hints'] ?? [],
            'phrases' => $row['phrases'] ?? [],
        ];
    }

    /** Chép tranh vào disk public/writing; trả đường dẫn tương đối để Resource dựng URL */
    private function copyImage(?string $image, string $dir): ?string
    {
        if (! $image) {
            return null;
        }
        $name = basename($image);
        $src = $dir.'/images/'.$name;
        if (! File::exists($src)) {
            $this->warn("Thiếu tranh $name");

            return null;
        }
        $target = 'writing/'.$name;
        if (! $this->option('dry-run')) {
            Storage::disk('public')->put($target, File::get($src));
        }

        return $target;
    }
}
