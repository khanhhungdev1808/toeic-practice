<?php

namespace App\Services;

/**
 * Tách lời thoại Part 1, 2 (lưu dạng văn bản, mỗi dòng một câu) thành từng câu để chép chính tả.
 *   Part 1: "(A) Customers are waiting...\n(B) ..."
 *   Part 2: "Question: Should we reserve...?\n(A) ...\n(B) ...\n(C) ..."
 * Frontend có hàm tương tự (lib/transcript.ts) cho phần hiển thị sau khi chấm, dùng cả bản dịch.
 */
class TranscriptService
{
    private const OPTION = '/^\(([A-D])\)\s*(.*)$/';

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
}
