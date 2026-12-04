<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Variant extends Model
{

    protected $fillable = [
        'size',
        'color',
        'gender',
        'price',
        'product_id',
        'sku',
        'active',
        'shopify_variant_gid',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'active' => 'boolean',
        ];
    }


    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function inventory()
    {
        return $this->hasOne(Inventory::class);
    }

    public function inventoryMovements()
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function carts()
    {
        return $this->belongsToMany(Cart::class, "cart_items")->using(CartItem::class)->withPivot("quantity")->withTimestamps();
    }

    public function orders()
    {
        return $this->belongsToMany(Order::class, "order_items")->using(OrderItem::class)->withPivot("quantity", "unit_price", "subtotal")->withTimestamps();
    }

}