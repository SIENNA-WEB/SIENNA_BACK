<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:35'],
            'last_name' => ['sometimes', 'required', 'string', 'max:30'],
            'second_last_name' => ['sometimes', 'nullable', 'string', 'max:35'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:50',
                Rule::unique('users', 'email')
                    ->ignore((int) $this->route('id')),
            ],
            'phone' => ['sometimes', 'nullable', 'digits:10'],
        ];
    }
}