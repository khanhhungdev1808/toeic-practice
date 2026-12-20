<?php

namespace App\Services;

/**
 * Quy đổi số câu đúng sang điểm TOEIC (5-495 mỗi kỹ năng, tổng 10-990).
 *
 * ETS không công bố bảng quy đổi cố định (mỗi đề được "equating" riêng),
 * nên đây là bảng ƯỚC TÍNH dựa trên các mốc thường được dùng khi luyện thi.
 * Giữa hai mốc, điểm được nội suy tuyến tính rồi làm tròn tới bội số của 5.
 *
 * Nếu đề không đủ 100 câu cho một kỹ năng (ví dụ đề chỉ có Part 5),
 * tỉ lệ đúng được quy về thang 100 câu để ra điểm ước tính.
 */
class ScoreService
{
    /** [số câu đúng / 100 => điểm] */
    private const LISTENING = [0 => 5, 10 => 30, 20 => 85, 30 => 140, 40 => 195, 50 => 250,
        60 => 305, 70 => 360, 80 => 415, 90 => 470, 95 => 495, 100 => 495];

    private const READING = [0 => 5, 10 => 25, 20 => 70, 30 => 120, 40 => 170, 50 => 220,
        60 => 275, 70 => 330, 80 => 385, 90 => 440, 97 => 495, 100 => 495];

    public function listening(int $correct, int $total): ?int
    {
        return $this->convert(self::LISTENING, $correct, $total);
    }

    public function reading(int $correct, int $total): ?int
    {
        return $this->convert(self::READING, $correct, $total);
    }

    /** Trả về null nếu đề không có câu nào thuộc kỹ năng này */
    private function convert(array $table, int $correct, int $total): ?int
    {
        if ($total <= 0) {
            return null;
        }

        $x = 100 * min($correct, $total) / $total; // quy về thang 100 câu
        $keys = array_keys($table);

        for ($i = 0; $i < count($keys) - 1; $i++) {
            [$x0, $x1] = [$keys[$i], $keys[$i + 1]];
            if ($x >= $x0 && $x <= $x1) {
                $y = $table[$x0] + ($x - $x0) * ($table[$x1] - $table[$x0]) / ($x1 - $x0);

                return (int) max(5, min(495, round($y / 5) * 5));
            }
        }

        return 495;
    }
}
