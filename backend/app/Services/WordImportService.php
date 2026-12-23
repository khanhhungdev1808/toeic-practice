<?php

namespace App\Services;

use App\Http\Requests\WordRequest;
use App\Models\Topic;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Nhập từ vựng từ CSV. Dòng đầu là tên cột: word, meaning (bắt buộc), ipa, pos, band, example.
 * Từ đã có trong chủ đề thì cập nhật (giữ tiến độ học của người dùng), dòng sai thì bỏ qua và báo số dòng.
 */
class WordImportService
{
    private const COLUMNS = ['word', 'meaning', 'ipa', 'pos', 'band', 'example'];

    public function import(Topic $topic, string $path): array
    {
        $handle = fopen($path, 'r');
        $first = (string) fgets($handle);
        // Excel trên máy tiếng Việt hay xuất CSV ngăn bằng ";" và thêm BOM ở đầu file
        $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $header = array_map(fn ($c) => strtolower(trim($c)), str_getcsv(preg_replace('/^\xEF\xBB\xBF/', '', $first), $separator, '"', ''));

        if (array_diff(['word', 'meaning'], $header)) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => ['Dòng đầu phải có cột word và meaning.']]);
        }

        $result = ['created' => 0, 'updated' => 0, 'skipped' => []];

        DB::transaction(function () use ($topic, $handle, $separator, $header, &$result) {
            $existing = $topic->words()->get()->keyBy(fn ($w) => mb_strtolower($w->word));

            for ($line = 2; ($cells = fgetcsv($handle, null, $separator, '"', '')) !== false; $line++) {
                if ($cells === [null]) {
                    continue; // dòng trống
                }

                $data = [];
                foreach ($header as $i => $column) {
                    $value = trim($cells[$i] ?? '');
                    if (in_array($column, self::COLUMNS, true) && $value !== '') {
                        $data[$column] = $value;
                    }
                }

                if (! mb_check_encoding($data, 'UTF-8') || Validator::make($data, WordRequest::RULES)->fails()) {
                    $result['skipped'][] = $line;

                    continue;
                }

                $key = mb_strtolower($data['word']);
                if ($word = $existing->get($key)) {
                    $word->update($data);
                    $result['updated']++;
                } else {
                    $existing->put($key, $topic->words()->create($data));
                    $result['created']++;
                }
            }
        });
        fclose($handle);

        return $result;
    }
}
