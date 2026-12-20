<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dùng cho admin tạo / sửa câu hỏi */
class QuestionRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('question')?->id;

        return [
            'code' => ['nullable', 'string', 'max:50', Rule::unique('questions', 'code')->ignore($id)],
            'part' => ['required', 'integer', 'between:1,7'],
            'category' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'integer', 'between:10,990'],
            'passage' => ['nullable', 'string'],
            'transcript' => ['nullable', 'string'],
            'stem' => ['nullable', 'string'],
            'answer' => ['required', 'in:A,B,C,D'],
            'translation' => ['nullable', 'string'],
            'explanation' => ['nullable', 'string'],
            'tip' => ['nullable', 'string'],
            'vocabulary' => ['nullable', 'string'],
            // Part 2 chỉ có 3 lựa chọn A-C, các Part khác có 4
            'choices' => ['required', 'array', 'min:3', 'max:4'],
            'choices.*.label' => ['required', 'in:A,B,C,D', 'distinct'],
            'choices.*.text' => ['nullable', 'string'],
            'audio' => ['nullable', 'file', 'mimes:mp3,wav,m4a', 'max:20480'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];
    }
}
