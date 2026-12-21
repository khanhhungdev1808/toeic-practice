<?php

namespace App\Services;

use App\Models\WritingTask;

/**
 * Kiểm tra tự động những gì máy làm được mà không cần AI:
 * - Viết câu theo tranh: có dùng đủ 2 từ cho sẵn (chấp nhận dạng -s/-ed/-ing đã khai báo), có đúng MỘT câu không.
 * - Email / bài luận: đếm số từ, so với mức tối thiểu và mức nên đạt.
 * Không chấm điểm ngữ pháp hay nội dung: việc đó để AI hoặc người học tự đối chiếu bài mẫu.
 */
class WritingCheckService
{
    /** @param  string[]  $answers */
    public function check(WritingTask $task, array $answers): array
    {
        $rules = $task->rules();

        if ($task->type === 'sentence') {
            $items = [];
            foreach ($task->content['items'] ?? [] as $i => $item) {
                $text = trim($answers[$i] ?? '');
                $used = $missing = [];
                foreach ($item['words'] as $word) {
                    ($this->containsAnyForm($text, $word['forms'] ?? [$word['text']]) ? $used[] = $word['text'] : $missing[] = $word['text']);
                }
                $words = $this->countWords($text);
                $items[] = [
                    'words' => $words,
                    'used' => $used,
                    'missing' => $missing,
                    'one_sentence' => $text === '' || $this->sentenceCount($text) === 1,
                    'ok' => $text !== '' && ! $missing && $words >= $rules['min_words'] && $this->sentenceCount($text) === 1,
                ];
            }

            return ['type' => 'sentence', 'items' => $items, 'word_count' => array_sum(array_column($items, 'words'))];
        }

        $words = $this->countWords($answers[0] ?? '');

        return [
            'type' => $task->type,
            'word_count' => $words,
            'min_words' => $rules['min_words'],
            'target_words' => $rules['target_words'],
            'enough' => $words >= $rules['min_words'],
            'reached_target' => $words >= $rules['target_words'],
        ];
    }

    /**
     * Chấm câu dịch giống trang gốc: đếm từ khoá có xuất hiện và tỉ lệ từ của câu mẫu mà người học cũng dùng.
     * Chỉ là đối chiếu từ vựng, không phải chấm ngữ pháp, nên giao diện ghi rõ "Độ khớp từ vựng".
     */
    public function translation(array $keywords, string $model, string $answer): array
    {
        $lower = mb_strtolower($answer);
        $hits = count(array_filter($keywords, fn ($k) => str_contains($lower, mb_strtolower($k))));
        $tokens = fn (string $t) => array_values(array_unique(array_filter(preg_split('/\s+/', preg_replace('/[^a-z0-9\s]/', ' ', strtolower($t))))));
        $mine = array_flip($tokens($answer));
        $modelWords = $tokens($model);
        $shared = count(array_filter($modelWords, fn ($w) => isset($mine[$w])));

        return [
            'keyword_hits' => $hits,
            'keyword_total' => count($keywords),
            'similarity' => $modelWords ? (int) round($shared / count($modelWords) * 100) : 0,
        ];
    }

    public function countWords(string $text): int
    {
        return preg_match_all("/[\\p{L}\\p{N}][\\p{L}\\p{N}'’-]*/u", $text);
    }

    /** Có ít nhất một dạng của từ xuất hiện nguyên từ (không khớp nửa chừng, vd. "pen" trong "open") */
    private function containsAnyForm(string $text, array $forms): bool
    {
        foreach ($forms as $form) {
            $pattern = '/(?<![\p{L}])'.$this->inflect(mb_strtolower($form)).'(?![\p{L}])/u';
            if (preg_match($pattern, mb_strtolower($text))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Đề cho phép đổi dạng từ (-s, -es, -ed, -ing), nên từ đầu tiên của cụm được thêm đuôi:
     * "look at" khớp "looking at", "give" khớp "gives/giving", "plan" khớp "plans".
     * Dạng bất quy tắc (give → gave) thì khai báo trong "forms" của dữ liệu đề.
     */
    private function inflect(string $form): string
    {
        $words = preg_split('/\s+/', trim($form));
        $first = array_shift($words);
        $stem = preg_quote($first, '/');
        if (str_ends_with($first, 'e')) {
            // make → making: bỏ e rồi thêm -ing
            $stem = preg_quote(substr($first, 0, -1), '/').'(?:e|es|ed|ing|e?d)';
        } elseif (str_ends_with($first, 'y')) {
            $stem = preg_quote(substr($first, 0, -1), '/').'(?:y|ies|ied|ying|ys|yed)';
        } else {
            // thêm phụ âm đôi cho trường hợp sit → sitting, plan → planned
            $last = preg_quote(substr($first, -1), '/');
            $stem .= '(?:'.$last.'?(?:ed|ing)|s|es)?';
        }

        return implode('\s+', array_merge([$stem], array_map(fn ($w) => preg_quote($w, '/'), $words)));
    }

    private function sentenceCount(string $text): int
    {
        // Bỏ dấu chấm cuối rồi đếm các dấu kết thúc câu còn lại ở giữa
        $parts = preg_split('/[.!?]+\s+(?=[A-Z])/', trim($text));

        return count(array_filter($parts, fn ($p) => trim($p) !== ''));
    }
}
