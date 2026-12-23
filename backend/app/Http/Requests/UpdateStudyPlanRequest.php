<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudyPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_score' => ['nullable', 'integer', 'between:10,990', 'multiple_of:5'],
            'target_score' => ['required', 'integer', 'in:450,550,650,750,850,990'],
            'daily_minutes' => ['required', 'integer', 'in:15,30,45,60,90'],
            'exam_date' => ['nullable', 'date', 'after_or_equal:today'],
            'days_per_week' => ['required', 'integer', 'in:5,6,7'],
            'priority_parts' => ['present', 'array', 'max:3'],
            'priority_parts.*' => ['integer', 'between:1,7', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return ['exam_date.after_or_equal' => 'Ngày thi phải từ hôm nay trở đi.', 'current_score.multiple_of' => 'Điểm TOEIC là bội số của 5.'];
    }
}
