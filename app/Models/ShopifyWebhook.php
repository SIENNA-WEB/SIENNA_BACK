<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopifyWebhook extends Model
{
    protected $fillable = [
        'webhook_id',
        'event_id',
        'shop',
        'topic',
        'shopify_order_id',
        'order_ref',
        'payload',
        'status',
        'error',
        'processed_at',
    ];

    protected $hidden = [
        'payload',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'encrypted:array',
            'processed_at' => 'datetime',
        ];
    }
}