<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:35'],
            'last_name' => ['required', 'string', 'max:30'],
            'second_last_name' => ['nullable', 'string', 'max:35'],
            'email' => ['required', 'email', 'max:50', 'unique:users,email'],
            'phone' => ['nullable', 'digits:10'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ];
    }
}