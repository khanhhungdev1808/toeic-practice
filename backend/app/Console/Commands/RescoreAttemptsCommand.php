<?php

namespace App\Console\Commands;

use App\Models\Attempt;
use App\Services\ScoreService;
use Illuminate\Console\Command;

/**
 * Chấm lại điểm quy đổi của các lượt thi đã nộp theo bảng hiện tại của ScoreService.
 * Dùng sau khi đổi bảng quy đổi (vd. chuyển sang bảng theo % của trang gốc): số câu đúng không đổi,
 * chỉ tính lại điểm Nghe, Đọc, tổng. Chạy lại bao nhiêu lần cũng được.
 */
class RescoreAttemptsCommand extends Command
{
    protected $signature = 'toeic:rescore';

    protected $description = 'Tính lại điểm quy đổi (thang 990) cho mọi lượt thi đã nộp';

    public function handle(ScoreService $scores): int
    {
        $changed = 0;
        Attempt::whereNotNull('submitted_at')->with('test.questions:id,part')->chunkById(100, function ($attempts) use ($scores, &$changed) {
            foreach ($attempts as $a) {
                // Số câu từng kỹ năng lấy từ đề, số câu đúng đã lưu lúc nộp
                $parts = $a->test->questions->pluck('part');
                $lTotal = $parts->filter(fn ($p) => $p <= 4)->count();
                $rTotal = $parts->count() - $lTotal;
                $l = $scores->listening((int) $a->listening_correct, $lTotal);
                $r = $scores->reading((int) $a->reading_correct, $rTotal);
                $a->fill([
                    'listening_score' => $l,
                    'reading_score' => $r,
                    'total_score' => ($l !== null && $r !== null) ? $l + $r : null,
                ]);
                if ($a->isDirty()) {
                    $a->save();
                    $changed++;
                }
            }
        });
        $this->info("Đã tính lại {$changed} lượt thi.");

        return self::SUCCESS;
    }
}
