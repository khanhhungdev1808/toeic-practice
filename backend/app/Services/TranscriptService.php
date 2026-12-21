<?php

namespace App\Services;

/**
 * Tách lời thoại Part 1, 2 (lưu dạng văn bản, mỗi dòng một câu) thành từng câu để chép chính tả.
 *   Part 1: "(A) Customers are waiting...\n(B) ..."
 *   Part 2: "Question: Should we reserve...?\n(A) ...\n(B) ...\n(C) ..."
 *   Part 3, 4: "N: Questions 32 through 34 refer to...\nW: Hi Marcus...\nM: I don't think so..."
 * Frontend có hàm tương tự (lib/transcript.ts) cho phần hiển thị sau khi chấm, dùng cả bản dịch.
 */
class TranscriptService
{
    private const OPTION = '/^\(([A-D])\)\s*(.*)$/';

    /** Tiền tố người nói của Part 3, 4: W, M, W1, M2, Woman, Man, N (người dẫn) */
    private const SPEAKER = '/^(woman|man|narrator|[wmn])\s*\d?\s*[:：]\s*(.*)$/iu';

    /** Câu dẫn đọc đề, có khi không có tiền tố "N:" */
    private const INTRO = '/^questions?\s+\d+\s*(?:through|to|and|-|–)\s*\d+\s+refers?\s+to\b/iu';

    private const PROMPT = '/^(?:question|statement|q|m|w|man|woman)\s*[:：]\s*/iu';

    /** @return list<array{kind: string, label: ?string, text: string}> */
    public function lines(?string $transcript): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', (string) $transcript) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match(self::OPTION, $line, $m)) {
                $out[] = ['kind' => 'option', 'label' => $m[1], 'text' => $m[2]];
            } else {
                $out[] = ['kind' => 'prompt', 'label' => null, 'text' => preg_replace(self::PROMPT, '', $line)];
            }
        }

        return $out;
    }

    /**
     * Lời thoại Part 3, 4 theo từng lượt nói. Bỏ dòng của người dẫn ("Questions 32 through 34 refer to...")
     * vì đó là câu đọc đề, không phải nội dung cần luyện nghe.
     *
     * @return list<array{kind: string, label: ?string, text: string}>
     */
    public function dialogue(?string $transcript): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', (string) $transcript) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match(self::INTRO, $line)) {
                continue;
            }
            $label = null;
            if (preg_match(self::SPEAKER, $line, $m)) {
                $who = strtoupper($m[1][0]);
                if ($who === 'N') {
                    continue;
                }
                $label = $who;
                $line = $m[2];
                if (preg_match(self::INTRO, $line)) {
                    continue;
                }
            }
            $out[] = ['kind' => 'speaker', 'label' => $label, 'text' => $line];
        }

        return $out;
    }
}
