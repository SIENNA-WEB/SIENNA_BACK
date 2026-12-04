<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $primaryKey = 'variant_id';

    public $incrementing = false;

    protected $fillable = [
        'variant_id',
        'stock',
        'reserved',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'reserved' => 'integer',
        ];
    }


    public function variant()
    {
        return $this->belongsTo(Variant::class);
    }

    public function getAvailableAttribute(): int
    {
        return max(0, $this->stock - $this->reserved);
    }

}