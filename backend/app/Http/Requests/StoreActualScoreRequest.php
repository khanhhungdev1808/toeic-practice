<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Điểm TOEIC luôn là bội số của 5: tổng 10–990, mỗi kỹ năng 5–495 */
class StoreActualScoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'exam_date' => ['required', 'date', 'before_or_equal:today'],
            'total_score' => ['required', 'integer', 'between:10,990', 'multiple_of:5'],
            'listening_score' => ['nullable', 'integer', 'between:5,495', 'multiple_of:5'],
            'reading_score' => ['nullable', 'integer', 'between:5,495', 'multiple_of:5'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            $l = $this->input('listening_score');
            $r = $this->input('reading_score');
            if ($l !== null && $r !== null && (int) $l + (int) $r !== (int) $this->input('total_score')) {
                $validator->errors()->add('total_score', 'Tổng điểm phải bằng Nghe + Đọc.');
            }
        }];
    }

    public function messages(): array
    {
        return ['exam_date.before_or_equal' => 'Ngày thi không được ở tương lai.', '*.multiple_of' => 'Điểm TOEIC là bội số của 5.'];
    }
}
