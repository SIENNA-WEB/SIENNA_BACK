<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{

    protected $fillable = [
        'order_id',
        'provider_reference',
        'amount',
        'transaction_date',
        'status',
        'purchase_attempt_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'datetime',
        ];
    }


    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function purchaseAttempt()
    {
        return $this->belongsTo(PurchaseAttempt::class);
    }

}