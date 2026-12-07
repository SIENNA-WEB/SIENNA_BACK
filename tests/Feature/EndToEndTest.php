<?php

use App\Models\User;
use App\Models\Role;
use App\Models\Order;
use App\Models\Variant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
    Notification::fake();

    $this->seed(DatabaseSeeder::class);

    $this->customer = User::factory()->create();

    $this->employee = User::factory()->create([
        'role_id' => Role::where('name', 'employee')->firstOrFail()->id,
        'active' => true,
    ]);

    $this->variant = Variant::where('sku', 'CAM-S-BLA')
        ->firstOrFail();

    $this->variant->update([
        'shopify_variant_gid' => 'gid://shopify/ProductVariant/9001',
    ]);

    config([
        'services.shopify.shop' => 'checkout-test.myshopify.com',
        'services.shopify.api_version' => '2026-10',
        'services.shopify.client_id' => 'test-client-id',
        'services.shopify.client_secret' => 'test-client-secret',
        'services.shopify.storefront_token' => 'test-storefront-token',
        'services.shopify.webhook_secret' => 'test-webhook-secret',
    ]);

    Http::preventStrayRequests();
});

function e2ePrepareOrder($test, Variant $variant): string
{
    $test->postJson('/api/v1/cart/items', [
        'variant_id' => $variant->id,
        'qty' => 2,
    ])->assertCreated();

    return $test->postJson('/api/v1/orders/prepare', [
        'delivery_method' => 'pickup',
    ])->assertCreated()->json('order_ref');
}

function e2eCheckout($test, string $ref): void
{
    $url = 'https://checkout-test.myshopify.com/cart/c/active-cart?key=test';

    Http::fake(function ($request) use ($url) {
        if (str_ends_with($request->url(), '/admin/oauth/access_token')) {
            return Http::response([
                'access_token' => 'test-admin-token',
                'expires_in' => 3600,
            ]);
        }

        return Http::response([
            'data' => [
                'cartCreate' => [
                    'cart' => [
                        'id' => 'gid://shopify/Cart/test-cart?key=test-key',
                        'checkoutUrl' => $url,
                        'totalQuantity' => 2,
                        'cost' => [
                            'totalAmount' => [
                                'amount' => '398.00',
                                'currencyCode' => 'MXN',
                            ],
                        ],
                        'lines' => [
                            'nodes' => [[
                                'quantity' => 2,
                                'merchandise' => [
                                    'id' => 'gid://shopify/ProductVariant/9001',
                                ],
                                'cost' => [
                                    'amountPerQuantity' => [
                                        'amount' => '199.00',
                                        'currencyCode' => 'MXN',
                                    ],
                                ],
                            ]],
                            'pageInfo' => [
                                'hasNextPage' => false,
                            ],
                        ],
                    ],
                    'userErrors' => [],
                ],
            ],
        ]);
    });

    $test->postJson("/api/v1/orders/{$ref}/checkout")
        ->assertOk()
        ->assertJsonPath('checkoutUrl', $url);
}

function e2eWebhook($test, string $ref, bool $cancel = false): void
{
    $payload = [
        'id' => 80001,
        'financial_status' => $cancel ? 'voided' : 'paid',
        'currency' => 'MXN',
        'total_price' => '398.00',
        'cancelled_at' => $cancel ? now()->toIso8601String() : null,
        'note_attributes' => [
            ['name' => 'order_ref', 'value' => $ref],
        ],
        'line_items' => [[
            'variant_id' => 9001,
            'quantity' => 2,
            'price' => '199.00',
        ]],
    ];

    $headers = [
        'X-Shopify-Shop-Domain' => 'checkout-test.myshopify.com',
        'X-Shopify-Topic' => $cancel ? 'orders/cancelled' : 'orders/paid',
        'X-Shopify-Webhook-Id' => 'e2e-webhook-001',
        'X-Shopify-Event-Id' => 'e2e-event-001',
        'X-Shopify-Hmac-Sha256' => base64_encode(
            hash_hmac(
                'sha256',
                json_encode($payload),
                'test-webhook-secret',
                true
            )
        ),
    ];

    $test->postJson(
        '/api/webhooks/shopify/orders',
        $payload,
        $headers
    )->assertOk();

    $test->artisan('shopify:process-webhooks')
        ->assertExitCode(0);
}

test('E2E registro autenticacion perfil y cierre de sesion', function () {
    $credentials = [
        'email' => 'e2e@example.com',
        'password' => 'SiennaTest123!',
    ];

    $this->postJson('/api/v1/auth/register', [
        ...$credentials,
        'name' => 'Usuario',
        'last_name' => 'Prueba',
        'password_confirmation' => $credentials['password'],
    ])->assertCreated();

    $login = $this->postJson(
        '/api/v1/auth/login',
        $credentials
    )->assertOk();

    $token = $login->json('token');

    expect($token)->not->toBeEmpty();

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk();

    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertSuccessful();

    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});

test('E2E compra completa desde catalogo hasta recoleccion', function () {
    Sanctum::actingAs($this->customer);

    $this->getJson('/api/v1/products')
        ->assertOk();

    $this->getJson('/api/v1/products/'.$this->variant->product_id)
        ->assertOk();

    $this->getJson('/api/v1/variants/'.$this->variant->id.'/availability')
        ->assertOk();

    $ref = e2ePrepareOrder($this, $this->variant);

    e2eCheckout($this, $ref);
    e2eWebhook($this, $ref);

    $this->getJson("/api/v1/orders/{$ref}/status")
        ->assertOk()
        ->assertJsonPath('status', Order::PAID);

    $order = Order::where('order_ref', $ref)->firstOrFail();

    $this->assertDatabaseHas('payments', [
        'order_id' => $order->id,
        'status' => 'confirmed',
        'amount' => 398,
    ]);

    Sanctum::actingAs($this->employee);

    $this->getJson('/api/v1/staff/orders')
        ->assertOk()
        ->assertJsonFragment(['order_ref' => $ref]);

    $this->patchJson("/api/v1/staff/orders/{$order->id}/ready")
        ->assertOk()
        ->assertJsonPath('status', Order::READY_FOR_PICKUP);

    $this->patchJson(
        "/api/v1/staff/orders/{$order->id}/delivered",
        ['pickup_code' => $ref]
    )->assertOk()
        ->assertJsonPath('status', Order::DELIVERED);

    Sanctum::actingAs($this->customer);

    $this->getJson('/api/v1/my/orders/'.$order->id)
        ->assertOk()
        ->assertJsonPath('status', Order::DELIVERED);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 18,
        'reserved' => 0,
    ]);
});

test('E2E compra cancelada recupera las existencias', function () {
    Sanctum::actingAs($this->customer);

    $ref = e2ePrepareOrder($this, $this->variant);

    e2eCheckout($this, $ref);
    e2eWebhook($this, $ref, true);

    $this->getJson("/api/v1/orders/{$ref}/status")
        ->assertOk()
        ->assertJsonPath('status', Order::CANCELED);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 20,
        'reserved' => 0,
    ]);

    $this->assertDatabaseCount('payments', 0);
});

test('E2E compra abandonada expira y libera inventario', function () {
    Sanctum::actingAs($this->customer);

    $ref = e2ePrepareOrder($this, $this->variant);

    $order = Order::where('order_ref', $ref)->firstOrFail();

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'reserved' => 2,
    ]);

    $order->purchaseAttempt()->update([
        'expires_at' => now()->subMinute(),
    ]);

    $order->purchaseAttempt->reservations()->update([
        'expires_at' => now()->subMinute(),
    ]);

    $this->artisan('reservations:expire')
        ->assertExitCode(0);

    $this->getJson("/api/v1/orders/{$ref}/status")
        ->assertOk()
        ->assertJsonPath('status', Order::CANCELED);

    $this->getJson('/api/v1/variants/'.$this->variant->id.'/availability')
        ->assertOk();

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 20,
        'reserved' => 0,
    ]);
});