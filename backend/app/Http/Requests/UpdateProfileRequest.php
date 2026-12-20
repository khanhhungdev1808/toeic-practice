<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        // "sometimes": chỉ kiểm tra trường nào được gửi lên, cho phép sửa từng phần
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'target_score' => ['sometimes', 'nullable', 'integer', 'in:450,550,650,750,850,990'],
            'daily_minutes' => ['sometimes', 'integer', 'in:15,30,45,60,90'],
            'exam_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return ['exam_date.after_or_equal' => 'Ngày thi phải từ hôm nay trở đi.'];
    }
}
