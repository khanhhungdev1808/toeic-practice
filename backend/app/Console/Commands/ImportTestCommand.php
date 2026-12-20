<?php

namespace App\Console\Commands;

use App\Services\TestImporter;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Ví dụ:
 *   php artisan toeic:import database/data/example-test
 *   php artisan toeic:import database/private-data/ets-test1 --dry-run
 */
class ImportTestCommand extends Command
{
    protected $signature = 'toeic:import
        {path : Thư mục chứa test.json và file audio/ảnh (tương đối với thư mục backend hoặc đường dẫn tuyệt đối)}
        {--dry-run : Chỉ kiểm tra dữ liệu, không ghi vào database}';

    protected $description = 'Nhập một đề thi từ thư mục test.json + audio/ảnh';

    public function handle(): int
    {
        $path = $this->argument('path');
        $dir = str_starts_with($path, '/') ? $path : base_path($path);

        try {
            $importer = new TestImporter($dir);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $summary = $importer->summary();
        $this->info("Đề: {$summary['title']} ({$summary['slug']})");
        $this->table(['Part', 'Số câu'], collect($summary['parts'])->map(fn ($n, $p) => [$p, $n])->values()->all());

        $ok = $importer->validate();
        foreach ($importer->warnings() as $w) {
            $this->warn("⚠ $w");
        }
        if (! $ok) {
            foreach ($importer->errors() as $e) {
                $this->error("✗ $e");
            }
            $this->line(count($importer->errors()).' lỗi. Chưa ghi gì vào database.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info('✓ Dữ liệu hợp lệ (dry-run: chưa ghi vào database).');

            return self::SUCCESS;
        }

        $test = $importer->import();
        $this->info("✓ Đã nhập đề \"{$test->title}\" với {$test->questions_count} câu.");

        return self::SUCCESS;
    }
}
