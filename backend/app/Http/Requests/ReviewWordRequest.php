<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewWordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'remembered' => ['required', 'boolean'],
        ];
    }
}
