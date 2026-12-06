<?php

use App\Models\Order;
use App\Models\User;
use App\Models\Variant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

function shopifyCheckoutCartPayload(
    string $url,
    string $variantGid,
    int $quantity,
    float $unitPrice
): array {
    return [
        'data' => [
            'cartCreate' => [
                'cart' => [
                    'id' => 'gid://shopify/Cart/test-cart?key=test-key',
                    'checkoutUrl' => $url,
                    'cost' => [
                        'totalAmount' => [
                            'amount' => number_format($quantity * $unitPrice, 2, '.', ''),
                            'currencyCode' => 'MXN',
                        ],
                    ],
                    'lines' => [
                        'nodes' => [[
                            'quantity' => $quantity,
                            'merchandise' => ['id' => $variantGid],
                            'cost' => [
                                'amountPerQuantity' => [
                                    'amount' => number_format($unitPrice, 2, '.', ''),
                                    'currencyCode' => 'MXN',
                                ],
                            ],
                        ]],
                        'pageInfo' => ['hasNextPage' => false],
                    ],
                ],
                'userErrors' => [],
            ],
        ],
    ];
}

beforeEach(function () {
    /** @var \Tests\TestCase $this */

    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);
    $this->customer = User::factory()->create();
    $this->variant = Variant::where('sku', 'CAM-S-BLA')->firstOrFail();
    $this->variant->update([
        'shopify_variant_gid' => 'gid://shopify/ProductVariant/9001',
    ]);

    config([
        'services.shopify.shop' => 'checkout-test.myshopify.com',
        'services.shopify.api_version' => '2026-10',
        'services.shopify.client_id' => 'test-client-id',
        'services.shopify.client_secret' => 'test-client-secret',
        'services.shopify.storefront_token' => 'test-storefront-token',
    ]);

    Sanctum::actingAs($this->customer);
});

function prepareShopifyCheckoutOrder($test, Variant $variant): array
{
    $test->postJson('/api/v1/cart/items', [
        'variant_id' => $variant->id,
        'qty' => 2,
    ])->assertCreated();

    $response = $test->postJson('/api/v1/orders/prepare', [
        'delivery_method' => 'pickup',
    ])->assertCreated();

    return [
        $response->json('order_ref'),
        $variant->shopify_variant_gid,
        (float) $variant->price,
    ];
}

test('regenera un enlace guardado que solo apunta a la portada de Shopify', function () {
    [$ref, $variantGid, $unitPrice] = prepareShopifyCheckoutOrder($this, $this->variant);
    $order = Order::where('order_ref', $ref)->firstOrFail();
    $order->update([
        'shopify_cart_gid' => 'gid://shopify/Cart/old-cart?key=old-key',
        'checkout_url' => 'https://checkout-test.myshopify.com/',
        'checkout_expires_at' => now()->addMinutes(10),
    ]);
    $checkoutUrl = 'https://checkout-test.myshopify.com/cart/c/active-cart?key=test';

    Http::fake(function (ClientRequest $request) use (
        $checkoutUrl,
        $variantGid,
        $unitPrice
    ) {
        if (str_ends_with($request->url(), '/admin/oauth/access_token')) {
            return Http::response([
                'access_token' => 'test-admin-token',
                'expires_in' => 3600,
            ]);
        }

        return Http::response(shopifyCheckoutCartPayload(
            $checkoutUrl,
            $variantGid,
            2,
            $unitPrice
        ));
    });

    $this->postJson("/api/v1/orders/{$ref}/checkout")
        ->assertOk()
        ->assertJsonPath('checkoutUrl', $checkoutUrl);

    $this->assertDatabaseHas('orders', [
        'order_ref' => $ref,
        'checkout_url' => $checkoutUrl,
        'shopify_cart_gid' => 'gid://shopify/Cart/test-cart?key=test-key',
    ]);
});

test('no entrega la portada si Shopify no devuelve una ruta de carrito', function () {
    [$ref, $variantGid, $unitPrice] = prepareShopifyCheckoutOrder($this, $this->variant);

    Http::fake(function (ClientRequest $request) use ($variantGid, $unitPrice) {
        if (str_ends_with($request->url(), '/admin/oauth/access_token')) {
            return Http::response([
                'access_token' => 'test-admin-token',
                'expires_in' => 3600,
            ]);
        }

        return Http::response(shopifyCheckoutCartPayload(
            'https://checkout-test.myshopify.com/',
            $variantGid,
            2,
            $unitPrice
        ));
    });

    $this->postJson("/api/v1/orders/{$ref}/checkout")
        ->assertStatus(502);

    $this->assertDatabaseHas('orders', [
        'order_ref' => $ref,
        'checkout_url' => null,
    ]);
});
