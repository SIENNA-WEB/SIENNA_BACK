<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\PurchaseAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function prepare(User $user): Order
    {
        return DB::transaction(function () use ($user) {

            $cart = Cart::where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            abort_if(!$cart, 409, 'El carrito está vacío.');

            // Reutilizar el pedido pendiente vigente.
            $existing = Order::where('user_id', $user->id)
                ->where('status', Order::PENDING_PAYMENT)
                ->whereHas('purchaseAttempt', function ($query) {
                    $query->where('expires_at', '>', now())
                        ->whereHas('reservations', function ($query) {
                            $query->where('status', 'active');
                        });
                })
                ->latest('id')
                ->first();

            if ($existing) {
                return $existing->load([
                    'variants.product',
                    'purchaseAttempt',
                ]);
            }

            $variants = $cart->variants()
                ->with('product.category')
                ->orderBy('variants.id')
                ->get();

            abort_if(
                $variants->isEmpty(),
                409,
                'El carrito está vacío.'
            );

            $totalCents = 0;
            $items = [];
            $inventories = [];

            foreach ($variants as $variant) {

                $quantity = (int) $variant->pivot->quantity;

                abort_if(
                    !$variant->product->active || $quantity <= 0,
                    409,
                    'Producto no disponible.'
                );

                $inventory = Inventory::where(
                    'variant_id',
                    $variant->id
                )->lockForUpdate()->first();

                abort_if(
                    !$inventory ||
                        ($inventory->stock - $inventory->reserved) < $quantity,
                    409,
                    'Inventario disponible insuficiente.'
                );

                abort_if(
                    !$variant->active
                        || !$variant->product->active
                        || !$variant->product->category->active
                        || $quantity <= 0,
                    409,
                    'Producto no disponible.'
                );

                $unitPriceCents = (int) round(
                    (float) $variant->price * 100
                );

                $subtotalCents = $unitPriceCents * $quantity;

                $totalCents += $subtotalCents;

                $items[$variant->id] = [
                    'quantity' => $quantity,
                    'unit_price' => $unitPriceCents / 100,
                    'subtotal' => $subtotalCents / 100,
                ];

                $inventories[$variant->id] = $inventory;
            }

            $expiresAt = now()->addMinutes(30);

            $attempt = PurchaseAttempt::create([
                'user_id' => $user->id,
                'status' => Order::PENDING_PAYMENT,
                'amount' => $totalCents / 100,
                'expires_at' => $expiresAt,
                'idempotency_key' => (string) Str::uuid(),
            ]);

            $order = Order::create([
                'user_id' => $user->id,
                'total' => $totalCents / 100,
                'currency' => 'MXN',
                'status' => Order::PENDING_PAYMENT,
                'purchase_attempt_id' => $attempt->id,
                'ordered_at' => now(),
            ]);

            $order->variants()->attach($items);

            foreach ($items as $variantId => $item) {

                $attempt->reservations()->create([
                    'variant_id' => $variantId,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'status' => 'active',
                    'expires_at' => $expiresAt,
                ]);

                $inventories[$variantId]->increment(
                    'reserved',
                    $item['quantity']
                );
            }

            $order->statusHistories()->create([
                'user_id' => $user->id,
                'status' => Order::PENDING_PAYMENT,
                'change_origin' => 'customer',
                'recorded_at' => now(),
            ]);

            return $order->load([
                'variants.product',
                'purchaseAttempt',
            ]);
        }, 3);
    }
}
