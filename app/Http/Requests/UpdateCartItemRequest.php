<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'qty' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ];
    }

    public function messages(): array
    {
        return [
            'qty.required' => 'La cantidad es obligatoria.',
            'qty.integer' => 'La cantidad debe ser un número entero.',
            'qty.min' => 'La cantidad debe ser mayor a cero.',
        ];
    }
}