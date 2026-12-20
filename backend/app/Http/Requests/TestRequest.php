<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dùng cho admin tạo / sửa đề */
class TestRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('test')?->id;

        return [
            'slug' => ['required', 'alpha_dash', 'max:100', Rule::unique('tests', 'slug')->ignore($id)],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'between:1,240'],
            'is_published' => ['boolean'],
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'distinct', 'exists:questions,id'],
        ];
    }
}
