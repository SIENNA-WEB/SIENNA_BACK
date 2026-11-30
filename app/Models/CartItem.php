<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class CartItem extends Pivot
{
    protected $table = 'cart_items';

    public $incrementing = false;

    protected $fillable = [
        'variant_id',
        'cart_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }


    public function variant()
    {
        return $this->belongsTo(Variant::class);
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

}