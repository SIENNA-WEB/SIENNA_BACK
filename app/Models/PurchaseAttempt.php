<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseAttempt extends Model
{

    protected $fillable = [
        'user_id',
        'status',
        'amount',
        'expires_at',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function order()
    {
        return $this->hasOne(Order::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

}