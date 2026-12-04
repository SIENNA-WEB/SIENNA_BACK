<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Preference extends Model
{
    protected $fillable = [
        'preferred_size',
        'preferred_color',
        'preferred_category',
        'preferred_sizes',
        'preferred_colors',
        'preferred_categories',
        'preferred_styles',
        'preferred_occasions',
        'min_budget',
        'max_budget',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'preferred_sizes' => 'array',
            'preferred_colors' => 'array',
            'preferred_categories' => 'array',
            'preferred_styles' => 'array',
            'preferred_occasions' => 'array',
            'min_budget' => 'decimal:2',
            'max_budget' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}