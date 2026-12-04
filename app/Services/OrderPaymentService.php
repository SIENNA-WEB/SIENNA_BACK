<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\PurchaseAttempt;
use App\Models\ShopifyWebhook;
use App\Notifications\OrderStatusNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderPaymentService
{
    public function process(int $webhookId): void
    {
        DB::transaction(function () use ($webhookId) {

            $event = ShopifyWebhook::whereKey($webhookId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($event->status !== 'pending') {
                return;
            }

            if (!$event->order_ref) {
                $this->finish($event, 'ignored');
                return;
            }

            $candidate = Order::where(
                'order_ref',
                $event->order_ref
            )->first();

            $this->ensure(
                $candidate !== null,
                'Pedido local inexistente.'
            );

            $attempt = PurchaseAttempt::whereKey(
                $candidate->purchase_attempt_id
            )->lockForUpdate()->firstOrFail();

            $order = Order::whereKey($candidate->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensure(
                !$order->shopify_order_id ||
                    $order->shopify_order_id === $event->shopify_order_id,
                'Identificador Shopify en conflicto.'
            );

            $this->ensure(
                !Order::where(
                    'shopify_order_id',
                    $event->shopify_order_id
                )->where('id', '!=', $order->id)->exists(),
                'Pedido Shopify asociado a otra orden.'
            );

            if ($event->topic === 'orders/paid') {
                $this->confirm($event, $order, $attempt);
            } elseif ($event->topic === 'orders/cancelled') {
                $this->cancel($event, $order, $attempt);
            } else {
                $this->finish($event, 'ignored');
            }
        }, 3);
    }

    private function confirm(
        ShopifyWebhook $event,
        Order $order,
        PurchaseAttempt $attempt
    ): void {
        $payload = $event->payload;

        $this->ensure(
            ($payload['financial_status'] ?? null) === 'paid',
            'El pago no está confirmado.'
        );

        $this->ensure(
            empty($payload['cancelled_at']),
            'Pedido Shopify cancelado.'
        );

        $this->ensure(
            ($payload['currency'] ?? null) === 'MXN'
                && isset($payload['total_price'])
                && $this->cents($payload['total_price'])
                === $this->cents($order->total),
            'Monto o moneda incorrectos.'
        );

        if (
            in_array($order->status, [
                Order::PAID,
                Order::READY_FOR_PICKUP,
                Order::DELIVERED,
            ], true)
            && $order->shopify_order_id === $event->shopify_order_id
        ) {
            $this->finish($event);
            return;
        }

        $this->ensure(
            $order->status === Order::PENDING_PAYMENT
                && $attempt->status === Order::PENDING_PAYMENT,
            'Pago recibido para un pedido no vigente.'
        );

        $this->ensure(
            $order->shopify_cart_gid !== null,
            'Pedido sin checkout registrado.'
        );

        $this->validateItems($order, $payload);

        $reservations = $attempt->reservations()
            ->where('status', 'active')
            ->orderBy('variant_id')
            ->lockForUpdate()
            ->get();

        $this->ensure(
            $reservations->isNotEmpty()
                && $reservations->count() === $order->variants->count(),
            'Reservas incompletas.'
        );

        foreach ($reservations as $reservation) {

            $variant = $order->variants->firstWhere(
                'id',
                $reservation->variant_id
            );

            $this->ensure(
                $variant !== null
                    && (int) $variant->pivot->quantity
                    === (int) $reservation->quantity,
                'Cantidad reservada incorrecta.'
            );

            $inventory = Inventory::where(
                'variant_id',
                $reservation->variant_id
            )->lockForUpdate()->firstOrFail();

            $quantity = (int) $reservation->quantity;

            $this->ensure(
                $inventory->stock >= $quantity
                    && $inventory->reserved >= $quantity,
                'Inventario reservado insuficiente.'
            );

            $inventory->update([
                'stock' => $inventory->stock - $quantity,
                'reserved' => $inventory->reserved - $quantity,
            ]);

            $reservation->update([
                'status' => 'consumed',
            ]);

            InventoryMovement::create([
                'variant_id' => $reservation->variant_id,
                'movement_type' => 'sale',
                'quantity' => $quantity,
                'reason' => 'Pago Shopify: ' . $order->order_ref,
                'movement_date' => now(),
                'user_id' => null,
            ]);
        }

        $order->payments()->create([
            'purchase_attempt_id' => $attempt->id,
            'provider_reference' => $event->shopify_order_id,
            'amount' => $order->total,
            'transaction_date' => now(),
            'status' => 'confirmed',
        ]);

        $attempt->update([
            'status' => Order::PAID,
        ]);

        $order->update([
            'status' => Order::PAID,
            'shopify_order_id' => $event->shopify_order_id,
        ]);

        $this->history($order, Order::PAID);

        $this->finish($event);

        $order->user->notify(
            new OrderStatusNotification(
                $order->order_ref,
                Order::PAID,
                (string) $order->total
            )
        );

        Log::info('order_paid', [
            'order_ref' => $order->order_ref,
        ]);
    }

    private function cancel(
        ShopifyWebhook $event,
        Order $order,
        PurchaseAttempt $attempt
    ): void {
        if ($order->status === Order::CANCELED) {
            $this->finish($event);
            return;
        }

        $this->ensure(
            $order->status === Order::PENDING_PAYMENT
                && $attempt->status === Order::PENDING_PAYMENT,
            'Cancelación requiere revisión manual.'
        );

        $this->ensure(
            ($event->payload['financial_status'] ?? null)
                === 'voided'
                || ($event->payload['financial_status'] ?? null)
                === 'pending',
            'Cancelación con posible pago requiere revisión.'
        );

        $this->validateItems($order, $event->payload);

        $reservations = $attempt->reservations()
            ->where('status', 'active')
            ->orderBy('variant_id')
            ->lockForUpdate()
            ->get();

        foreach ($reservations as $reservation) {

            $inventory = Inventory::where(
                'variant_id',
                $reservation->variant_id
            )->lockForUpdate()->firstOrFail();

            $this->ensure(
                $inventory->reserved >= $reservation->quantity,
                'Reserva inconsistente.'
            );

            $inventory->decrement(
                'reserved',
                $reservation->quantity
            );

            $reservation->update([
                'status' => 'released',
            ]);
        }

        $attempt->update([
            'status' => Order::CANCELED,
        ]);

        $order->update([
            'status' => Order::CANCELED,
            'shopify_order_id' => $event->shopify_order_id,
        ]);

        $this->history($order, Order::CANCELED);

        $this->finish($event);
    }

    private function validateItems(
        Order $order,
        array $payload
    ): void {
        $order->load('variants');

        $expected = [];

        foreach ($order->variants as $variant) {

            $this->ensure(
                $variant->shopify_variant_gid !== null,
                'Variante sin identificador Shopify.'
            );

            $expected[$variant->shopify_variant_gid] = [
                'quantity' => (int) $variant->pivot->quantity,
                'price' => $this->cents(
                    $variant->pivot->unit_price
                ),
            ];
        }

        foreach ($payload['line_items'] ?? [] as $line) {

            $gid = 'gid://shopify/ProductVariant/'
                . ($line['variant_id'] ?? '');

            $item = $expected[$gid] ?? null;

            $this->ensure(
                $item !== null
                    && (int) ($line['quantity'] ?? 0)
                    === $item['quantity']
                    && isset($line['price'])
                    && $this->cents($line['price']) === $item['price'],
                'Artículos Shopify no coinciden.'
            );

            unset($expected[$gid]);
        }

        $this->ensure(
            empty($expected),
            'Faltan artículos del pedido.'
        );
    }

    private function history(
        Order $order,
        string $status
    ): void {
        $order->statusHistories()->create([
            'user_id' => null,
            'status' => $status,
            'change_origin' => 'shopify',
            'recorded_at' => now(),
        ]);
    }

    private function finish(
        ShopifyWebhook $event,
        string $status = 'processed'
    ): void {
        $event->update([
            'status' => $status,
            'error' => null,
            'processed_at' => now(),
        ]);
    }

    private function ensure(
        bool $condition,
        string $message
    ): void {
        if (!$condition) {
            throw new DomainException($message);
        }
    }

    private function cents($amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
