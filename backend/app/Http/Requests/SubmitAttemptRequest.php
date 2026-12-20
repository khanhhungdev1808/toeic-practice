<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitAttemptRequest extends FormRequest
{
    public function rules(): array
    {
        // answers: { "<question_id>": "A" | "B" | "C" | "D" | null }
        return [
            'answers' => ['present', 'array'],
            'answers.*' => ['nullable', 'in:A,B,C,D'],
        ];
    }
}
