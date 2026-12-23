<?php

namespace App\Services;

use App\Models\Test;
use Illuminate\Support\Collection;

/**
 * Chọn câu cho từng kiểu thi của một đề. Cách chọn phải CỐ ĐỊNH (không ngẫu nhiên),
 * để lúc bắt đầu, lúc nộp và lúc xem lại luôn ra cùng một bộ câu mà không cần lưu danh sách.
 */
class SectionService
{
    public const SECTIONS = ['full', 'lc', 'rc', 'mini'];

    /** Mini test: số câu mỗi Part (12 Nghe + 13 Đọc = 25 câu), giống trang gốc */
    private const MINI = [1 => 2, 2 => 4, 3 => 3, 4 => 3, 5 => 5, 6 => 4, 7 => 4];

    private const MINUTES = ['lc' => 45, 'rc' => 75, 'mini' => 20];

    public function minutes(Test $test, string $section): int
    {
        return self::MINUTES[$section] ?? $test->duration_minutes;
    }

    /** Câu của đề theo kiểu thi, giữ đúng thứ tự trong đề */
    public function questions(Test $test, string $section, array $with = []): Collection
    {
        $all = $test->questions()->with($with)->get();

        return match ($section) {
            'lc' => $all->filter(fn ($q) => $q->isListening())->values(),
            'rc' => $all->reject(fn ($q) => $q->isListening())->values(),
            'mini' => $this->mini($all),
            default => $all,
        };
    }

    /**
     * Lấy trọn từng nhóm câu (cùng đoạn văn / đoạn nghe), không cắt nửa chừng.
     * Nhóm Part 7 dài ngắn khác nhau nên chọn tổ hợp nhóm cho ra đúng (hoặc gần nhất) số câu cần.
     */
    private function mini(Collection $all): Collection
    {
        $picked = collect();
        foreach (self::MINI as $part => $want) {
            // $best[n] = các nhóm cộng lại được đúng n câu (tìm thấy đầu tiên, theo thứ tự trong đề)
            $best = [0 => []];
            foreach ($all->where('part', $part)->groupBy(fn ($q) => $q->question_group_id ?? "q{$q->id}") as $set) {
                foreach (array_keys($best) as $n) {
                    $total = $n + $set->count();
                    if ($total <= $want && ! isset($best[$total])) {
                        $best[$total] = [...$best[$n], $set];
                    }
                }
                if (isset($best[$want])) {
                    break;
                }
            }
            $picked = $picked->concat(collect($best[max(array_keys($best))])->flatten(1));
        }

        return $picked->values();
    }
}
