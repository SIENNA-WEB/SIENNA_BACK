<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'preferred_sizes' => ['present', 'array', 'max:20'],
            'preferred_sizes.*' => ['string', 'max:3', 'distinct'],

            'preferred_colors' => ['present', 'array', 'max:30'],
            'preferred_colors.*' => ['string', 'max:30', 'distinct'],

            'preferred_categories' => ['present', 'array', 'max:30'],
            'preferred_categories.*' => ['string', 'max:50', 'distinct'],

            'preferred_styles' => ['present', 'array', 'max:30'],
            'preferred_styles.*' => ['string', 'max:50', 'distinct'],

            'preferred_occasions' => ['present', 'array', 'max:30'],
            'preferred_occasions.*' => ['string', 'max:50', 'distinct'],

            'min_budget' => [
                'present', 'nullable', 'numeric',
                'min:0', 'max:99999999.99'
            ],

            'max_budget' => [
                'present', 'nullable', 'numeric',
                'min:0', 'max:99999999.99',
                'gte:min_budget'
            ],
        ];
    }
}