<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\Test;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * Nhập một đề thi từ thư mục chứa test.json + file audio/ảnh.
 * Định dạng file: xem docs/IMPORT_FORMAT.md.
 *
 * Chạy lại nhiều lần an toàn: câu hỏi và nhóm câu được nhận diện bằng mã
 * "<slug>-q<số câu>" và "<slug>-g<số câu đầu nhóm>", nên lần sau sẽ cập nhật thay vì tạo trùng.
 */
class TestImporter
{
    /** @var string[] lỗi dữ liệu, dạng "Câu 12: ..." */
    private array $errors = [];

    /** @var string[] cảnh báo, không chặn việc nhập */
    private array $warnings = [];

    private string $dir;

    private array $data;

    public function __construct(string $dir)
    {
        $this->dir = rtrim($dir, '/');
        $file = "{$this->dir}/test.json";

        if (! is_file($file)) {
            throw new RuntimeException("Không tìm thấy file $file");
        }
        $data = json_decode(file_get_contents($file), true);
        if (! is_array($data)) {
            throw new RuntimeException('test.json không phải JSON hợp lệ: '.json_last_error_msg());
        }
        $this->data = $data;
    }

    /** Kiểm tra toàn bộ dữ liệu. Trả về true nếu không có lỗi. */
    public function validate(): bool
    {
        $this->errors = $this->warnings = [];

        $v = Validator::make($this->data, [
            'slug' => ['required', 'alpha_dash', 'max:100'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'between:1,240'],
            'expected_questions' => ['nullable', 'integer', 'min:1'],
            'items' => ['required', 'array', 'min:1'],
        ]);
        foreach ($v->errors()->all() as $msg) {
            $this->errors[] = "Đề: $msg";
        }
        if ($this->errors) {
            return false;
        }

        $number = 0;
        $lastPart = 0;
        foreach ($this->data['items'] as $i => $item) {
            if (isset($item['group'])) {
                $part = $item['group']['part'] ?? null;
                $label = 'Nhóm câu '.($number + 1);
                if (! in_array($part, [3, 4, 6, 7], true)) {
                    $this->errors[] = "$label: group.part phải là 3, 4, 6 hoặc 7.";
                }
                $this->checkFile($item['group']['audio'] ?? null, $label);
                $this->checkFile($item['group']['image'] ?? null, $label);
                if (in_array($part, [3, 4], true) && empty($item['group']['audio'])) {
                    $this->errors[] = "$label: Part $part cần file audio.";
                }
                if (in_array($part, [6, 7], true) && empty($item['group']['passage']) && empty($item['group']['image'])) {
                    $this->errors[] = "$label: Part $part cần passage hoặc image.";
                }
                if (empty($item['questions']) || ! is_array($item['questions'])) {
                    $this->errors[] = "$label: thiếu danh sách questions.";

                    continue;
                }
                foreach ($item['questions'] as $q) {
                    $this->checkQuestion($q + ['part' => $part], ++$number, inGroup: true);
                }
            } else {
                $part = $item['part'] ?? null;
                $this->checkQuestion($item, ++$number, inGroup: false);
                if (in_array($part, [3, 4, 6, 7], true)) {
                    $this->warnings[] = "Câu $number: Part $part thường nằm trong một group.";
                }
            }

            if ($part && $part < $lastPart) {
                $this->warnings[] = "Câu $number: Part $part đứng sau Part $lastPart, thứ tự Part có thể bị đảo.";
            }
            $lastPart = $part ?: $lastPart;
        }

        $expected = $this->data['expected_questions'] ?? null;
        if ($expected && $expected !== $number) {
            $this->errors[] = "Đề có $number câu, nhưng expected_questions là $expected.";
        }

        return ! $this->errors;
    }

    private function checkQuestion(array $q, int $n, bool $inGroup): void
    {
        $part = $q['part'] ?? null;
        $label = "Câu $n";

        if (! is_int($part) || $part < 1 || $part > 7) {
            $this->errors[] = "$label: part phải là số từ 1 đến 7.";

            return;
        }

        $labels = array_keys($this->choicesOf($q));
        if (! in_array($q['answer'] ?? null, $labels, true)) {
            $this->errors[] = "$label: answer phải là một trong ".implode(', ', $labels).'.';
        }
        if ($part === 2 && count($labels) !== 3) {
            $this->errors[] = "$label: Part 2 có đúng 3 lựa chọn A-C.";
        }
        if ($part !== 2 && count($labels) !== 4) {
            $this->errors[] = "$label: Part $part có đúng 4 lựa chọn A-D.";
        }
        if (in_array($part, [1, 2], true) && ! $inGroup && empty($q['audio'])) {
            $this->errors[] = "$label: Part $part cần file audio.";
        }
        if ($part === 1 && empty($q['image'])) {
            $this->errors[] = "$label: Part 1 cần ảnh.";
        }
        if ($part === 5 && empty($q['stem'])) {
            $this->errors[] = "$label: Part 5 cần stem (nội dung câu).";
        }
        $this->checkFile($q['audio'] ?? null, $label);
        $this->checkFile($q['image'] ?? null, $label);
    }

    private function checkFile(?string $path, string $label): void
    {
        if ($path && ! is_file("{$this->dir}/$path")) {
            $this->errors[] = "$label: không tìm thấy file $path.";
        }
    }

    /**
     * Lựa chọn của câu: {"A": "text", ...}. Part 1, 2 nghe đáp án qua audio
     * nên có thể bỏ trống: tự tạo A-D (Part 1) hoặc A-C (Part 2), không có chữ.
     */
    private function choicesOf(array $q): array
    {
        if (! empty($q['choices']) && is_array($q['choices'])) {
            return $q['choices'];
        }
        $labels = ($q['part'] ?? null) === 2 ? ['A', 'B', 'C'] : ['A', 'B', 'C', 'D'];

        return array_fill_keys($labels, null);
    }

    /** Ghi vào database. Gọi validate() trước. Trả về đề đã nhập. */
    public function import(): Test
    {
        if (! $this->validate()) {
            throw new RuntimeException('Dữ liệu còn lỗi, hãy gọi validate() để xem chi tiết.');
        }

        $slug = $this->data['slug'];

        return DB::transaction(function () use ($slug) {
            $test = Test::updateOrCreate(['slug' => $slug], [
                'title' => $this->data['title'],
                'description' => $this->data['description'] ?? null,
                'duration_minutes' => $this->data['duration_minutes'],
                'is_published' => $this->data['is_published'] ?? true,
            ]);

            $number = 0;
            $sync = [];
            $groupCodes = [];

            foreach ($this->data['items'] as $item) {
                if (isset($item['group'])) {
                    $g = $item['group'];
                    $code = "$slug-g".($number + 1);
                    $groupCodes[] = $code;
                    $group = QuestionGroup::updateOrCreate(['code' => $code], [
                        'part' => $g['part'],
                        'passage' => $g['passage'] ?? null,
                        'transcript' => $g['transcript'] ?? null,
                        'translation' => $g['translation'] ?? null,
                        'audio_path' => $this->storeFile($g['audio'] ?? null, $slug),
                        'image_path' => $this->storeFile($g['image'] ?? null, $slug),
                    ]);
                    foreach ($item['questions'] as $q) {
                        $question = $this->saveQuestion($q + ['part' => $g['part']], $slug, ++$number, $group->id);
                        $sync[$question->id] = ['position' => $number];
                    }
                } else {
                    $question = $this->saveQuestion($item, $slug, ++$number, null);
                    $sync[$question->id] = ['position' => $number];
                }
            }

            $test->questions()->sync($sync);

            // Xóa câu / nhóm của lần nhập trước không còn trong file (ví dụ đề bị bớt câu)
            Question::where('code', 'like', "$slug-q%")->whereNotIn('id', array_keys($sync))->delete();
            QuestionGroup::where('code', 'like', "$slug-g%")->whereNotIn('code', $groupCodes)->delete();

            return $test->loadCount('questions');
        });
    }

    private function saveQuestion(array $q, string $slug, int $n, ?int $groupId): Question
    {
        $question = Question::updateOrCreate(['code' => "$slug-q$n"], [
            'question_group_id' => $groupId,
            'part' => $q['part'],
            'category' => $q['category'] ?? null,
            'level' => $q['level'] ?? null,
            'passage' => $q['passage'] ?? null,
            'transcript' => $q['transcript'] ?? null,
            'stem' => $q['stem'] ?? null,
            'answer' => $q['answer'],
            'translation' => $q['translation'] ?? null,
            'explanation' => $q['explanation'] ?? null,
            'tip' => $q['tip'] ?? null,
            'vocabulary' => $q['vocabulary'] ?? null,
            'audio_path' => $this->storeFile($q['audio'] ?? null, $slug),
            'image_path' => $this->storeFile($q['image'] ?? null, $slug),
        ]);

        $question->choices()->delete();
        foreach ($this->choicesOf($q) as $label => $text) {
            $question->choices()->create(['label' => $label, 'text' => $text]);
        }

        return $question;
    }

    /** Copy file vào storage/app/public/tests/<slug>/..., trả về đường dẫn lưu trong DB */
    private function storeFile(?string $path, string $slug): ?string
    {
        if (! $path) {
            return null;
        }
        $target = "tests/$slug/$path";
        Storage::disk('public')->put($target, file_get_contents("{$this->dir}/$path"));

        return $target;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function warnings(): array
    {
        return $this->warnings;
    }

    /** Thống kê nhanh: số câu theo từng Part */
    public function summary(): array
    {
        $parts = [];
        foreach ($this->data['items'] as $item) {
            if (isset($item['group'])) {
                $p = $item['group']['part'] ?? 0;
                $parts[$p] = ($parts[$p] ?? 0) + count($item['questions'] ?? []);
            } else {
                $p = $item['part'] ?? 0;
                $parts[$p] = ($parts[$p] ?? 0) + 1;
            }
        }
        ksort($parts);

        return ['slug' => $this->data['slug'] ?? '?', 'title' => $this->data['title'] ?? '?', 'parts' => $parts];
    }
}
