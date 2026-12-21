<?php

namespace App\Services;

use App\Models\User;
use App\Models\Word;

/**
 * Lịch ôn từ vựng theo hệ thống hộp Leitner.
 *
 * Hộp 1 → 5, số ngày chờ trước lần ôn kế tiếp tăng dần (1, 2, 4, 7, 15 ngày).
 * - Nhớ đúng: lên 1 hộp (tối đa hộp 5).
 * - Quên: quay về hộp 1, ôn lại ngày mai.
 * Từ ở hộp 5 được coi là "đã thuộc" nhưng vẫn có lịch ôn để không bị quên hẳn.
 */
class LeitnerService
{
    public const MAX_BOX = 5;

    /** [hộp => số ngày chờ] */
    public const INTERVALS = [1 => 1, 2 => 2, 3 => 4, 4 => 7, 5 => 15];

    /** Ghi nhận một lần ôn: nhớ hay quên */
    public function review(User $user, Word $word, bool $remembered): array
    {
        $current = $user->words()->where('word_id', $word->id)->first()?->pivot;
        // Từ mới (chưa có trong danh sách) coi như đang ở hộp 0
        $box = $current ? (int) $current->box : 0;
        $box = $remembered ? min(self::MAX_BOX, $box + 1) : 1;

        return $this->save($user, $word, $box, ($current->review_count ?? 0) + 1);
    }

    /** Người dùng tự đánh dấu: "đã thuộc" vào thẳng hộp 5, "đang học" về hộp 1 */
    public function setStatus(User $user, Word $word, string $status): array
    {
        $current = $user->words()->where('word_id', $word->id)->first()?->pivot;

        return $this->save($user, $word, $status === 'known' ? self::MAX_BOX : 1, ($current->review_count ?? 0) + 1);
    }

    private function save(User $user, Word $word, int $box, int $reviewCount): array
    {
        $data = [
            'status' => $box >= self::MAX_BOX ? 'known' : 'learning',
            'box' => $box,
            'review_count' => $reviewCount,
            'last_reviewed_at' => now(),
            'next_review_at' => now()->addDays(self::INTERVALS[$box]),
        ];
        $user->words()->syncWithoutDetaching([$word->id => $data]);

        return ['word_id' => $word->id] + $data;
    }
}
