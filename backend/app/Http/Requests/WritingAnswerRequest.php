<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Bài làm Viết: mảng câu trả lời (viết câu: 5 phần tử; email/luận: 1 phần tử) */
class WritingAnswerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1', 'max:10'],
            'answers.*' => ['nullable', 'string', 'max:6000'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:36000'],
        ];
    }
}
