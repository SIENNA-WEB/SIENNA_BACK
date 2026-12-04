<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PurchaseAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(
        private ShopifyService $shopify
    ) {}

    public function create(User $user, string $ref): array
    {
        return DB::transaction(function () use ($user, $ref) {

            $candidate = Order::where('order_ref', $ref)
                ->where('user_id', $user->id)
                ->firstOrFail();

            $attempt = PurchaseAttempt::whereKey(
                $candidate->purchase_attempt_id
            )->lockForUpdate()->firstOrFail();

            $order = Order::whereKey($candidate->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $order->status !== Order::PENDING_PAYMENT
                || $attempt->status !== Order::PENDING_PAYMENT
                || $attempt->expires_at->isPast(),
                409,
                'El pedido ya no admite pagos.'
            );

            $order->load('variants');

            abort_if($order->variants->isEmpty(), 409);

            $reservations = $attempt->reservations()
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->get()
                ->keyBy('variant_id');

            $lines = [];
            $expected = [];

            foreach ($order->variants as $variant) {

                $reservation = $reservations->get($variant->id);

                abort_if(
                    !$reservation
                    || $reservation->quantity !==
                        (int) $variant->pivot->quantity,
                    409,
                    'Reserva de inventario inválida.'
                );

                abort_if(
                    !$variant->shopify_variant_gid,
                    409,
                    'Variante no vinculada con Shopify.'
                );

                $lines[] = [
                    'merchandiseId' =>
                        $variant->shopify_variant_gid,
                    'quantity' =>
                        (int) $variant->pivot->quantity,
                ];

                $expected[$variant->shopify_variant_gid] = [
                    'quantity' =>
                        (int) $variant->pivot->quantity,
                    'price' => $this->cents(
                        $variant->pivot->unit_price
                    ),
                ];
            }

            // Reutilizar un checkout vigente.
            if (
                $order->checkout_url
                && $order->checkout_expires_at
                && $order->checkout_expires_at->isFuture()
            ) {
                if ($this->checkoutUrlIsUsable($order->checkout_url)) {
                    return $this->checkoutData($order);
                }

                $order->update([
                    'shopify_cart_gid' => null,
                    'checkout_url' => null,
                    'checkout_expires_at' => null,
                ]);
            }

            $query = <<<'GRAPHQL'
            mutation CreateCart($input: CartInput!) {
                cartCreate(input: $input) {
                    cart {
                        id
                        checkoutUrl
                        totalQuantity
                        cost {
                            totalAmount {
                                amount
                                currencyCode
                            }
                        }
                        lines(first: 250) {
                            nodes {
                                quantity
                                merchandise {
                                    ... on ProductVariant {
                                        id
                                    }
                                }
                                cost {
                                    amountPerQuantity {
                                        amount
                                        currencyCode
                                    }
                                }
                            }
                            pageInfo {
                                hasNextPage
                            }
                        }
                    }
                    userErrors {
                        field
                        message
                    }
                }
            }
            GRAPHQL;

            $data = $this->shopify->storefront(
                $query,
                [
                    'input' => [
                        'lines' => $lines,
                        'attributes' => [
                            [
                                'key' => 'order_ref',
                                'value' => $order->order_ref,
                            ],
                        ],
                        'buyerIdentity' => [
                            'countryCode' => 'MX',
                        ],
                    ],
                ]
            );

            $result = $data['cartCreate'];

            abort_if(
                !empty($result['userErrors'])
                || empty($result['cart']),
                409,
                'Shopify no pudo crear el carrito.'
            );

            $cart = $result['cart'];

            $total = $cart['cost']['totalAmount'];

            abort_if(
                $total['currencyCode'] !== 'MXN'
                || $this->cents($total['amount']) !==
                    $this->cents($order->total),
                409,
                'El precio de Shopify no coincide.'
            );

            abort_if(
                $cart['lines']['pageInfo']['hasNextPage']
                || count($cart['lines']['nodes']) !==
                    count($expected),
                409,
                'El carrito de Shopify no coincide.'
            );

            foreach ($cart['lines']['nodes'] as $line) {

                $gid = $line['merchandise']['id'];
                $item = $expected[$gid] ?? null;
                $price = $line['cost']['amountPerQuantity'];

                abort_if(
                    !$item
                    || $line['quantity'] !== $item['quantity']
                    || $price['currencyCode'] !== 'MXN'
                    || $this->cents($price['amount']) !==
                        $item['price'],
                    409,
                    'Los artículos de Shopify no coinciden.'
                );

                unset($expected[$gid]);
            }

            abort_if(!empty($expected), 409);

            $url = $cart['checkoutUrl'];

            abort_if(
                !$this->checkoutUrlIsUsable($url),
                502,
                'Shopify devolvió la portada de la tienda en lugar del checkout.'
            );

            abort_if($attempt->expires_at->isPast(), 409);

            $order->update([
                'shopify_cart_gid' => $cart['id'],
                'checkout_url' => $url,
                'checkout_expires_at' => $attempt->expires_at,
            ]);

            return $this->checkoutData($order);
        });
    }

    private function cents($amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function checkoutUrlIsUsable(mixed $url): bool
    {
        if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && strtolower($parts['scheme'] ?? '') === 'https'
            && !empty($parts['host'])
            && trim($parts['path'] ?? '', '/') !== '';
    }

    private function checkoutData(Order $order): array
    {
        return [
            'order_ref' => $order->order_ref,
            'checkoutUrl' => $order->checkout_url,
            'status' => $order->status,
            'total' => (float) $order->total,
            'currency' => $order->currency,
            'expires_at' => $order->checkout_expires_at,
        ];
    }
}