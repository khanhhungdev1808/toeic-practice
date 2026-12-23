<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Admin thêm / sửa từ. Luật này cũng dùng cho từng dòng khi nhập CSV. */
class WordRequest extends FormRequest
{
    public const RULES = [
        'word' => ['required', 'string', 'max:255'],
        'meaning' => ['required', 'string', 'max:2000'],
        'ipa' => ['nullable', 'string', 'max:255'],
        'pos' => ['nullable', 'string', 'max:50'],
        'band' => ['nullable', 'integer', 'between:10,990'],
        'example' => ['nullable', 'string', 'max:2000'],
    ];

    public function rules(): array
    {
        return self::RULES + ['topic_id' => ['required', 'exists:topics,id']];
    }
}
