<?php

namespace App\Contracts;

use App\Exceptions\WritingGraderException;
use App\Models\WritingTask;

/**
 * Bộ chấm bài viết bằng AI. Tách thành interface để:
 * - test dùng bản giả (không gọi API thật, không tốn tiền),
 * - sau này đổi nhà cung cấp hoặc model chỉ cần viết lớp mới.
 */
interface WritingGrader
{
    /**
     * @param  string[]  $answers
     * @return array{score:int, max:int, level:string, summary:string, items:array, fixes:array, tip:string}
     *
     * @throws WritingGraderException
     */
    public function grade(WritingTask $task, array $answers): array;
}
