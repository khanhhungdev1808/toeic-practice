<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LockUserRequest extends FormRequest
{
    public function rules(): array
    {
        return ['locked' => ['required', 'boolean']];
    }
}
