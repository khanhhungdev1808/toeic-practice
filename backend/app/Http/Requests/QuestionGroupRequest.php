<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Admin sửa phần dùng chung của một nhóm câu (quyền đã chặn ở middleware) */
class QuestionGroupRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'passage' => ['nullable', 'string'],
            'transcript' => ['nullable', 'string'],
            'translation' => ['nullable', 'string'],
            'audio' => ['nullable', 'file', 'mimes:mp3,wav,m4a', 'max:20480'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];
    }
}
