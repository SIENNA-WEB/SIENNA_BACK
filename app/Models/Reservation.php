<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{

    protected $fillable = [
        'variant_id',
        'purchase_attempt_id',
        'quantity',
        'unit_price',
        'status',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }


    public function variant()
    {
        return $this->belongsTo(Variant::class);
    }

    public function purchaseAttempt()
    {
        return $this->belongsTo(PurchaseAttempt::class);
    }

}