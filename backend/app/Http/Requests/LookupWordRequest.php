<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LookupWordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['word' => ['required', 'string', 'max:40', "regex:/^[A-Za-z][A-Za-z' -]*$/"]];
    }
}
