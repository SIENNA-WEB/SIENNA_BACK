<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxPriceRules = ['sometimes', 'numeric', 'min:0'];

        if ($this->has('min_price')) {
            $maxPriceRules[] = 'gte:min_price';
        }

        return [
            'search' => ['sometimes', 'string', 'max:100'],
            'category' => ['sometimes', 'integer', 'min:1'],
            'size' => ['sometimes', 'string', 'max:30'],
            'color' => ['sometimes', 'string', 'max:50'],
            'min_price' => ['sometimes', 'numeric', 'min:0'],
            'max_price' => $maxPriceRules,
            'sort' => [
                'sometimes',
                'in:price_asc,price_desc,name_asc,name_desc,newest',
            ],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}