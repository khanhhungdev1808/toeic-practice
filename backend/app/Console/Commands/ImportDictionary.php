<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Nạp từ điển Anh–Việt của Hồ Ngọc Đức (Free Vietnamese Dictionary Project, giấy phép GPL, ~108.000 mục).
 * Không kèm file trong repo: lệnh tự tải một lần về storage rồi nạp vào database.
 *
 * Định dạng file: "@từ /phiên âm/", "*  loại từ", "- nghĩa", "=ví dụ+ dịch", "!thành ngữ".
 */
class ImportDictionary extends Command
{
    private const SOURCE = 'https://raw.githubusercontent.com/yenthanh132/avdict-database-sqlite-converter/master/anhviet109K.txt';

    /** Popup chỉ cần vài nghĩa đầu, giữ hết thì vừa nặng vừa khó đọc */
    private const MAX_SENSES = 3;

    private const MAX_MEANINGS = 4;

    protected $signature = 'dictionary:import {file? : đường dẫn file anhviet109K.txt đã tải sẵn}';

    protected $description = 'Tải và nạp từ điển Anh–Việt cho tính năng nhấp đúp tra từ';

    public function handle(): int
    {
        $path = $this->argument('file') ?? storage_path('app/dictionary/anhviet109K.txt');

        if (! $this->argument('file') && ! File::exists($path)) {
            $this->info('Đang tải từ điển (khoảng 14 MB)...');
            File::ensureDirectoryExists(dirname($path));
            // Tải vào file tạm trước, để lần tải dở dang không bị coi là file hoàn chỉnh
            Http::timeout(600)->sink("$path.part")->get(self::SOURCE)->throw();
            File::move("$path.part", $path);
        }
        if (! File::exists($path)) {
            $this->error("Không thấy file: $path");

            return self::FAILURE;
        }

        $rows = [];
        $entry = null;
        $flush = function () use (&$entry, &$rows) {
            if ($entry && ($senses = array_values(array_filter($entry['senses'], fn ($s) => $s['meanings'])))) {
                $rows[] = ['word' => $entry['word'], 'ipa' => $entry['ipa'], 'senses' => json_encode($senses, JSON_UNESCAPED_UNICODE)];
            }
            if (count($rows) >= 1000) {
                DB::table('dictionary_entries')->insertOrIgnore($rows);
                $rows = [];
            }
            $entry = null;
        };

        DB::transaction(function () use ($path, $flush, &$entry, &$rows) {
            DB::table('dictionary_entries')->delete();
            $idiom = false;
            foreach (File::lines($path) as $line) {
                $line = trim(preg_replace('/^\xEF\xBB\xBF/', '', $line));
                $mark = substr($line, 0, 1);
                $text = trim(substr($line, 1));

                if ($mark === '@') {
                    $flush();
                    $idiom = false;
                    [$word, $ipa] = array_pad(explode(' /', $text, 2), 2, null);
                    $word = mb_strtolower(trim($word));
                    $entry = $word === '' || mb_strlen($word) > 100 ? null
                        : ['word' => $word, 'ipa' => $ipa === null ? null : mb_substr(rtrim($ipa, '/ '), 0, 150), 'senses' => []];
                } elseif (! $entry) {
                    continue;
                } elseif ($mark === '*') {
                    $idiom = false;
                    if (count($entry['senses']) < self::MAX_SENSES) {
                        $entry['senses'][] = ['pos' => $text, 'meanings' => [], 'example' => null];
                    } else {
                        $idiom = true; // đã đủ: bỏ qua phần còn lại
                    }
                } elseif ($mark === '!') {
                    $idiom = true; // nghĩa trong thành ngữ không phải nghĩa của từ
                } elseif ($idiom) {
                    continue;
                } elseif ($mark === '-') {
                    if (! $entry['senses']) {
                        $entry['senses'][] = ['pos' => '', 'meanings' => [], 'example' => null];
                    }
                    $last = array_key_last($entry['senses']);
                    if (count($entry['senses'][$last]['meanings']) < self::MAX_MEANINGS) {
                        $entry['senses'][$last]['meanings'][] = $text;
                    }
                } elseif ($mark === '=' && $entry['senses']) {
                    $last = array_key_last($entry['senses']);
                    $entry['senses'][$last]['example'] ??= str_replace('+', ' —', $text);
                }
            }
            $flush();
            if ($rows) {
                DB::table('dictionary_entries')->insertOrIgnore($rows);
            }
        });

        // đếm trong database: MySQL coi các từ chỉ khác dấu (d'hote, d'hôte) là trùng và bỏ bớt
        $this->info('Đã nạp '.DB::table('dictionary_entries')->count().' mục từ.');

        return self::SUCCESS;
    }
}
