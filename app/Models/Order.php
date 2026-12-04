<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    public const PENDING_PAYMENT = 'pendiente_pago';
    public const PAID = 'pagado';
    public const CANCELED = 'cancelado';
    public const READY_FOR_PICKUP = 'para_retiro';
    public const DELIVERED = 'entregado';

    protected $fillable = [
        'user_id',
        'order_ref',
        'total',
        'currency',
        'status',
        'purchase_attempt_id',
        'ordered_at',
        'shopify_cart_gid',
        'checkout_url',
        'checkout_expires_at',
        'shopify_order_id',
    ];

    protected $hidden = [
        'shopify_cart_gid',
        'checkout_url',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'ordered_at' => 'datetime',
            'checkout_expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->order_ref ??= (string) Str::uuid();
        });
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
        return $this->belongsToMany(
            Variant::class,
            'order_items'
        )
            ->using(OrderItem::class)
            ->withPivot('quantity', 'unit_price', 'subtotal')
            ->withTimestamps();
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