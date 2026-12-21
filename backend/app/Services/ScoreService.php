<?php

namespace App\Services;

/**
 * Quy đổi số câu đúng sang điểm TOEIC (5-495 mỗi kỹ năng, tổng 10-990).
 *
 * Dùng đúng bảng của trang gốc (đọc từ mã chấm điểm chạy ở trình duyệt của họ): tra theo
 * PHẦN TRĂM câu đúng của từng kỹ năng, làm tròn tới 1%, mỗi bảng 101 mức (0%..100%).
 * Nhờ tính theo phần trăm nên đề ngắn (vd. chỉ Part 5) vẫn ra điểm ước tính cùng thang.
 * ETS không công bố bảng cố định (mỗi đề "equating" riêng), nên đây vẫn là bảng ƯỚC TÍNH.
 */
class ScoreService
{
    /** Điểm Nghe theo % câu đúng (chỉ số = phần trăm) */
    private const LISTENING = [
        5, 5, 5, 5, 5, 5, 5, 10, 15, 20,
        25, 30, 35, 40, 45, 50, 55, 60, 65, 70,
        75, 80, 85, 90, 95, 100, 110, 115, 120, 125,
        130, 135, 140, 145, 150, 160, 165, 170, 175, 180,
        185, 190, 195, 200, 210, 215, 220, 225, 230, 235,
        240, 250, 255, 260, 265, 270, 280, 285, 290, 295,
        300, 310, 315, 320, 325, 330, 340, 345, 350, 355,
        360, 370, 375, 380, 385, 390, 400, 405, 410, 415,
        420, 425, 430, 435, 440, 445, 450, 455, 460, 465,
        470, 475, 480, 485, 490, 495, 495, 495, 495, 495,
        495,
    ];

    /** Điểm Đọc theo % câu đúng: phần Đọc khó lấy điểm hơn ở mức thấp và trung bình */
    private const READING = [
        5, 5, 5, 5, 5, 5, 5, 5, 5, 10,
        15, 20, 25, 30, 35, 40, 45, 50, 55, 60,
        65, 70, 75, 80, 85, 90, 95, 100, 105, 110,
        115, 120, 125, 130, 135, 140, 145, 150, 155, 160,
        165, 170, 175, 180, 185, 190, 195, 200, 205, 210,
        215, 220, 225, 230, 235, 240, 245, 250, 255, 260,
        265, 270, 275, 280, 285, 290, 295, 300, 305, 310,
        315, 320, 325, 330, 335, 340, 345, 350, 355, 360,
        365, 370, 375, 380, 385, 390, 395, 400, 405, 410,
        420, 430, 440, 450, 460, 470, 480, 485, 490, 495,
        495,
    ];

    public function listening(int $correct, int $total): ?int
    {
        return $this->convert(self::LISTENING, $correct, $total);
    }

    public function reading(int $correct, int $total): ?int
    {
        return $this->convert(self::READING, $correct, $total);
    }

    /**
     * Ước tính cần đúng bao nhiêu câu để đạt điểm mục tiêu.
     * Chia đều Nghe và Đọc (cùng số câu đúng trên 100) rồi tìm số câu nhỏ nhất
     * mà tổng điểm quy đổi đạt mục tiêu. Đây chỉ là MỘT phương án, không phải cách duy nhất.
     *
     * @return array{target:int, correct_per_skill:int, total_correct:int, percent:int, listening:int, reading:int}
     */
    public function target(int $score): array
    {
        $score = max(10, min(990, $score));

        for ($n = 0; $n <= 100; $n++) {
            $listening = $this->listening($n, 100);
            $reading = $this->reading($n, 100);
            if ($listening + $reading >= $score) {
                break;
            }
        }

        $n = min($n, 100);

        return [
            'target' => $score,
            'correct_per_skill' => $n,
            'total_correct' => $n * 2,
            'percent' => $n, // trên thang 100 câu mỗi kỹ năng nên số câu cũng là phần trăm
            'listening' => $this->listening($n, 100),
            'reading' => $this->reading($n, 100),
        ];
    }

    /** Trả về null nếu đề không có câu nào thuộc kỹ năng này */
    private function convert(array $table, int $correct, int $total): ?int
    {
        if ($total <= 0) {
            return null;
        }
        $percent = (int) round(100 * min($correct, $total) / $total);

        return $table[max(0, min(100, $percent))];
    }
}
