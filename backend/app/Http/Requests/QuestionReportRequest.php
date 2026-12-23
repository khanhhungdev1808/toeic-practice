<?php

namespace App\Http\Requests;

use App\Models\QuestionReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestionReportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in(QuestionReport::REASONS)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
