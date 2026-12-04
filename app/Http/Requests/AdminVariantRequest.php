<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminVariantRequest extends FormRequest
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
            'product_id' => [
                $this->isMethod('POST') ? 'required' : 'prohibited',
                'integer',
                'exists:products,id',
            ],
            'sku' => [
                $required,
                'required',
                'string',
                'max:50',
                Rule::unique('variants', 'sku')
                    ->ignore((int) $this->route('id')),
            ],
            'size' => [$required, 'required', 'string', 'max:3'],
            'color' => [$required, 'required', 'string', 'max:30'],
            'gender' => ['sometimes', 'nullable', 'string', 'max:20'],
            'price' => [
                $required,
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99',
            ],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}