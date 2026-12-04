<?php

namespace App\Services;

use App\Models\Order;
use RuntimeException;

class ShopifyReconciliationService
{
    public function __construct(
        private ShopifyService $shopify
    ) {}

    public function reconcile(
        ?string $reference = null,
        int $days = 7
    ): array {
        $query = Order::query();

        if ($reference !== null) {
            $query->where('order_ref', $reference);
        } else {
            $query->where(
                'ordered_at',
                '>=',
                now()->subDays($days)
            );
        }

        $results = [];

        foreach ($query->lazyById(100) as $order) {
            $remote = $this->findShopifyOrder($order);

            $results[] = [
                $order->order_ref,
                $order->status,
                $remote
                    ? ($remote['cancelledAt']
                        ? 'CANCELLED'
                        : $remote['displayFinancialStatus'])
                    : 'NO ENCONTRADO',
                $this->compare($order, $remote),
            ];
        }

        return $results;
    }

    private function findShopifyOrder(Order $order): ?array
    {
        if (!$order->shopify_order_id) {
            return null;
        }

        $query = <<<'GRAPHQL'
        query ReconcileOrder($id: ID!) {
            order(id: $id) {
                id
                name
                cancelledAt
                displayFinancialStatus
                totalPriceSet {
                    shopMoney {
                        amount
                        currencyCode
                    }
                }
                customAttributes {
                    key
                    value
                }
            }
        }
        GRAPHQL;

        $id = (string) $order->shopify_order_id;

        if (!str_starts_with($id, 'gid://shopify/Order/')) {
            $id = 'gid://shopify/Order/' . $id;
        }

        $data = $this->shopify->admin($query, [
            'id' => $id,
        ]);

        if (!array_key_exists('order', $data)) {
            throw new RuntimeException(
                'Respuesta de Shopify incompleta.'
            );
        }

        return $data['order'];
    }

    private function compare(
        Order $order,
        ?array $remote
    ): string {
        if (!$remote) {
            if ($order->shopify_order_id) {
                return 'REVISAR: pedido Shopify no encontrado';
            }

            if ($order->status === Order::CANCELED) {
                return 'Sin vinculo remoto; verificar si hubo pago';
            }

            if ($order->status === Order::PENDING_PAYMENT) {
                return 'Pendiente de vincular o confirmar pago';
            }

            return 'REVISAR: pedido sin identificador Shopify';
        }

        $attributes = collect(
            $remote['customAttributes'] ?? []
        );

        $reference = $attributes
            ->firstWhere('key', 'order_ref')['value'] ?? null;

        if ($reference !== $order->order_ref) {
            return 'REVISAR: referencia incorrecta';
        }

        $money = $remote['totalPriceSet']['shopMoney'] ?? [];

        if (
            ($money['currencyCode'] ?? null) !== $order->currency
            || !isset($money['amount'])
            || $this->cents($money['amount'])
                !== $this->cents($order->total)
        ) {
            return 'REVISAR: importe o moneda incorrectos';
        }

        $financialStatus = $remote['displayFinancialStatus'];

        $locallyPaid = in_array($order->status, [
            Order::PAID,
            Order::READY_FOR_PICKUP,
            Order::DELIVERED,
        ], true);

        if (in_array($financialStatus, [
            'REFUNDED',
            'PARTIALLY_REFUNDED',
        ], true)) {
            return 'REVISAR: reembolso registrado en Shopify';
        }

        if (!empty($remote['cancelledAt'])) {
            if (
                $order->status === Order::CANCELED
                && in_array($financialStatus, [
                    'VOIDED',
                    'PENDING',
                ], true)
            ) {
                return 'OK: cancelado';
            }

            return 'REVISAR: cancelacion remota';
        }

        if ($financialStatus === 'PAID') {
            if (!$locallyPaid) {
                return 'REVISAR: pago no reflejado localmente';
            }

            $payments = $order->payments()
                ->where('status', 'confirmed')
                ->where(
                    'provider_reference',
                    $order->shopify_order_id
                )
                ->get();

            if (
                $payments->count() !== 1
                || $this->cents($payments->sum('amount'))
                    !== $this->cents($order->total)
            ) {
                return 'REVISAR: registro de pago inconsistente';
            }

            return 'OK: pago confirmado';
        }

        if ($locallyPaid) {
            return 'REVISAR: pago local no confirmado en Shopify';
        }

        if ($order->status === Order::CANCELED) {
            return 'REVISAR: cancelacion local no reflejada';
        }

        if (in_array($financialStatus, [
            'PENDING',
            'AUTHORIZED',
        ], true)) {
            return 'Pendiente de confirmacion';
        }

        return 'REVISAR: estado financiero ' . $financialStatus;
    }

    private function cents($amount): int
    {
        return (int) round((float) $amount * 100);
    }
}