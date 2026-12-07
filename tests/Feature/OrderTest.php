<?php

use App\Models\User;
use App\Models\Variant;
use App\Models\Order;
use App\Models\Inventory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);

    $this->customer = User::factory()->create();

    $this->variant = Variant::where('sku', 'CAM-S-BLA')
        ->firstOrFail();

    Sanctum::actingAs($this->customer);
});

test('preparar un pedido crea una reserva y calcula el total', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $response = $this->postJson('/api/v1/orders/prepare', [
        'delivery_method' => 'pickup',
    ])->assertCreated();

    $order = Order::where(
        'order_ref', $response->json('order_ref')
    )->firstOrFail();

    expect($order->status)->toBe(Order::PENDING_PAYMENT);
    expect((float) $order->total)->toBe(398.0);

    $this->assertDatabaseHas('reservations', [
        'purchase_attempt_id' => $order->purchase_attempt_id,
        'variant_id' => $this->variant->id,
        'quantity' => 2,
        'status' => 'active',
    ]);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 20,
        'reserved' => 2,
    ]);
});

test('preparar dos veces un pedido no duplica las reservas', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $first = $this->postJson('/api/v1/orders/prepare', [
        'delivery_method' => 'pickup',
    ])->assertCreated();

    $this->postJson('/api/v1/orders/prepare', [
        'delivery_method' => 'pickup',
    ])->assertOk()
        ->assertJsonPath('order_ref', $first->json('order_ref'));

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('reservations', 1);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'reserved' => 2,
    ]);
});

test('no se puede preparar un pedido con carrito vacio', function () {
    $this->postJson('/api/v1/orders/prepare', [
        'delivery_method' => 'pickup',
    ])->assertStatus(409);

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('reservations', 0);
});

test('no se puede reservar mas inventario del disponible', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    Inventory::where('variant_id', $this->variant->id)
        ->update(['stock' => 1]);

    $this->postJson('/api/v1/orders/prepare', [
        'delivery_method' => 'pickup',
    ])->assertStatus(409);

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('reservations', 0);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 1,
        'reserved' => 0,
    ]);
});

test('una reserva expirada libera el inventario', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $response = $this->postJson('/api/v1/orders/prepare', [
        'delivery_method' => 'pickup',
    ])->assertCreated();

    $order = Order::where(
        'order_ref', $response->json('order_ref')
    )->firstOrFail();

    $order->purchaseAttempt()->update([
        'expires_at' => now()->subMinute(),
    ]);

    $order->purchaseAttempt->reservations()->update([
        'expires_at' => now()->subMinute(),
    ]);

    $this->artisan('reservations:expire')
        ->assertExitCode(0);

    expect($order->fresh()->status)
        ->toBe(Order::CANCELED);

    $this->assertDatabaseHas('reservations', [
        'purchase_attempt_id' => $order->purchase_attempt_id,
        'status' => 'expired',
    ]);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 20,
        'reserved' => 0,
    ]);
});