<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{

    protected $fillable = [
        'user_id',
        'total',
        'status',
        'purchase_attempt_id',
        'ordered_at',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'ordered_at' => 'datetime',
        ];
    }


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function purchaseAttempt()
    {
        return $this->belongsTo(PurchaseAttempt::class);
    }

    public function variants()
    {
        return $this->belongsToMany(Variant::class, "order_items")->using(OrderItem::class)->withPivot("quantity", "unit_price", "subtotal")->withTimestamps();
    }

    public function statusHistories()
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

}