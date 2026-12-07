<?php

use App\Models\Order;
use App\Models\User;
use App\Models\Variant;
use App\Models\ShopifyWebhook;
use App\Services\OrderPaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
    Notification::fake();
    Http::preventStrayRequests();

    $this->seed(DatabaseSeeder::class);

    $this->customer = User::factory()->create();

    $this->variant = Variant::where('sku', 'CAM-S-BLA')
        ->firstOrFail();

    $this->variant->update([
        'shopify_variant_gid' => 'gid://shopify/ProductVariant/9001',
    ]);

    Sanctum::actingAs($this->customer);

    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $response = $this->postJson('/api/v1/orders/prepare', [
        'delivery_method' => 'pickup',
    ])->assertCreated();

    $this->order = Order::where(
        'order_ref',
        $response->json('order_ref')
    )->firstOrFail();

    $this->order->update([
        'shopify_cart_gid' => 'gid://shopify/Cart/test-payment',
        'checkout_url' => 'https://checkout-test.myshopify.com/cart/c/test',
        'checkout_expires_at' => now()->addMinutes(20),
    ]);
});

function createPaymentTestEvent(
    Order $order,
    string $topic = 'orders/paid',
    array $changes = []
): ShopifyWebhook {
    $payload = array_replace([
        'id' => 80001,
        'financial_status' => 'paid',
        'currency' => 'MXN',
        'total_price' => '398.00',
        'cancelled_at' => null,
        'line_items' => [
            [
                'variant_id' => 9001,
                'quantity' => 2,
                'price' => '199.00',
            ],
        ],
    ], $changes);

    config([
        'services.shopify.shop' => 'checkout-test.myshopify.com',
        'services.shopify.webhook_secret' => 'test-webhook-secret',
    ]);

    $event = new ShopifyWebhook();

    $event->forceFill([
        'webhook_id' => (string) \Illuminate\Support\Str::uuid(),
        'event_id' => (string) \Illuminate\Support\Str::uuid(),
        'shop' => 'checkout-test.myshopify.com',
        'topic' => $topic,
        'shopify_order_id' => 'gid://shopify/Order/80001',
        'order_ref' => $order->order_ref,
        'payload' => $payload,
        'status' => 'pending',
    ]);

    $event->save();

    return $event;
}

test('un pago confirmado actualiza el pedido y descuenta inventario', function () {
    $event = createPaymentTestEvent($this->order);

    app(OrderPaymentService::class)->process($event->id);

    expect($this->order->fresh()->status)
        ->toBe(Order::PAID);

    expect($event->fresh()->status)
        ->toBe('processed');

    $this->assertDatabaseHas('purchase_attempts', [
        'id' => $this->order->purchase_attempt_id,
        'status' => Order::PAID,
    ]);

    $this->assertDatabaseHas('payments', [
        'order_id' => $this->order->id,
        'amount' => 398,
        'status' => 'confirmed',
    ]);

    $this->assertDatabaseHas('reservations', [
        'purchase_attempt_id' => $this->order->purchase_attempt_id,
        'status' => 'consumed',
    ]);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 18,
        'reserved' => 0,
    ]);

    $this->assertDatabaseHas('inventory_movements', [
        'variant_id' => $this->variant->id,
        'movement_type' => 'sale',
        'quantity' => 2,
    ]);

    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $this->order->id,
        'status' => Order::PAID,
        'change_origin' => 'shopify',
    ]);
});

test('procesar pagos repetidos no duplica pagos ni descuentos', function () {
    $event = createPaymentTestEvent($this->order);

    $service = app(OrderPaymentService::class);

    $service->process($event->id);
    $service->process($event->id);

    $duplicate = createPaymentTestEvent($this->order);

    $service->process($duplicate->id);

    expect($duplicate->fresh()->status)
        ->toBe('processed');

    expect($this->order->fresh()->status)
        ->toBe(Order::PAID);

    $this->assertDatabaseCount('payments', 1);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 18,
        'reserved' => 0,
    ]);

    expect(
        \App\Models\InventoryMovement::where(
            'variant_id',
            $this->variant->id
        )->where('movement_type', 'sale')->count()
    )->toBe(1);
});

test('cancelar un pedido pendiente libera el inventario reservado', function () {
    $event = createPaymentTestEvent(
        $this->order,
        'orders/cancelled',
        [
            'financial_status' => 'voided',
            'cancelled_at' => now()->toIso8601String(),
        ]
    );

    app(OrderPaymentService::class)->process($event->id);

    expect($this->order->fresh()->status)
        ->toBe(Order::CANCELED);

    expect($event->fresh()->status)
        ->toBe('processed');

    $this->assertDatabaseHas('purchase_attempts', [
        'id' => $this->order->purchase_attempt_id,
        'status' => Order::CANCELED,
    ]);

    $this->assertDatabaseHas('reservations', [
        'purchase_attempt_id' => $this->order->purchase_attempt_id,
        'status' => 'released',
    ]);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 20,
        'reserved' => 0,
    ]);

    $this->assertDatabaseCount('payments', 0);
});

test('rechaza pagos con importe incorrecto sin modificar inventario', function () {
    $event = createPaymentTestEvent(
        $this->order,
        'orders/paid',
        ['total_price' => '1.00']
    );

    expect(
        fn () => app(OrderPaymentService::class)->process($event->id)
    )->toThrow(\DomainException::class);

    expect($this->order->fresh()->status)
        ->toBe(Order::PENDING_PAYMENT);

    $this->assertDatabaseCount('payments', 0);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 20,
        'reserved' => 2,
    ]);

    $this->assertDatabaseHas('reservations', [
        'purchase_attempt_id' => $this->order->purchase_attempt_id,
        'status' => 'active',
    ]);
});

test('rechaza pagos con moneda incorrecta sin modificar inventario', function () {
    $event = createPaymentTestEvent(
        $this->order,
        'orders/paid',
        ['currency' => 'USD']
    );

    expect(
        fn () => app(OrderPaymentService::class)->process($event->id)
    )->toThrow(\DomainException::class);

    expect($this->order->fresh()->status)
        ->toBe(Order::PENDING_PAYMENT);

    $this->assertDatabaseCount('payments', 0);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 20,
        'reserved' => 2,
    ]);

    $this->assertDatabaseHas('reservations', [
        'purchase_attempt_id' => $this->order->purchase_attempt_id,
        'status' => 'active',
    ]);
});