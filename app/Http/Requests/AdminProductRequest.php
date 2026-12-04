<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST')
            ? 'required'
            : 'sometimes';

        return [
            'name' => [$required, 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'brand' => [$required, 'required', 'string', 'max:50'],
            'category_id' => [
                $required,
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('active', true),
            ],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}