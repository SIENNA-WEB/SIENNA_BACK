<?php

use App\Models\User;
use App\Models\Variant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    /** @var \Tests\TestCase $this */

    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);

    $this->customer = User::factory()->create();

    $this->variant = Variant::where('sku', 'CAM-S-BLA')
        ->firstOrFail();

    Sanctum::actingAs($this->customer);
});

test('un cliente puede consultar su carrito vacio', function () {
    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonCount(0, 'items');
});

test('un cliente puede agregar una variante al carrito', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $cart = $this->customer->cart()->firstOrFail();

    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->id,
        'variant_id' => $this->variant->id,
        'quantity' => 2,
    ]);
});

test('un cliente puede actualizar la cantidad', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $this->patchJson(
        "/api/v1/cart/items/{$this->variant->id}",
        ['qty' => 3]
    )->assertOk();

    $cart = $this->customer->cart()->firstOrFail();

    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->id,
        'variant_id' => $this->variant->id,
        'quantity' => 3,
    ]);
});

test('un cliente puede eliminar una variante del carrito', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $this->deleteJson(
        "/api/v1/cart/items/{$this->variant->id}"
    )->assertNoContent();

    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonCount(0, 'items');
});

test('no se puede agregar una variante agotada', function () {
    $variant = Variant::where('sku', 'CAM-M-NEG')
        ->firstOrFail();

    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $variant->id,
        'qty' => 1,
    ])->assertConflict();
});

test('no se puede superar el inventario disponible', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 999,
    ])->assertConflict();
});

test('no se puede actualizar una cantidad superior al stock', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $this->patchJson(
        "/api/v1/cart/items/{$this->variant->id}",
        ['qty' => 999]
    )->assertConflict();
});

test('el carrito rechaza cantidades invalidas', function ($qty) {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => $qty,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['qty']);
})->with([0, -1, 1.5]);

test('el carrito rechaza una variante inexistente', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => 999999,
        'qty' => 1,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['variant_id']);
});

test('los carritos estan aislados entre clientes', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $otherCustomer = User::factory()->create();

    Sanctum::actingAs($otherCustomer);

    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonCount(0, 'items');

    Sanctum::actingAs($this->customer);

    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonCount(1, 'items');
});

test('un cliente no puede eliminar una linea del carrito ajeno', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $cart = $this->customer->cart()->firstOrFail();

    Sanctum::actingAs(User::factory()->create());

    $this->deleteJson(
        "/api/v1/cart/items/{$this->variant->id}"
    )->assertNotFound();

    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->id,
        'variant_id' => $this->variant->id,
        'quantity' => 2,
    ]);
});

test('el carrito calcula correctamente los totales', function () {
    $otherVariant = Variant::where('sku', 'PAN-M-NEG')
        ->firstOrFail();

    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $otherVariant->id,
        'qty' => 1,
    ])->assertCreated();

    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonPath('totals.items_count', 3)
        ->assertJsonPath('totals.subtotal', 947)
        ->assertJsonPath('totals.total', 947)
        ->assertJsonPath('totals.currency', 'MXN');
});

test('los totales se recalculan al actualizar una cantidad', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $this->patchJson(
        "/api/v1/cart/items/{$this->variant->id}",
        ['qty' => 3]
    )->assertOk()
        ->assertJsonPath('totals.items_count', 3)
        ->assertJsonPath('totals.total', 597);
});

test('los totales se recalculan al eliminar una variante', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $this->deleteJson(
        "/api/v1/cart/items/{$this->variant->id}"
    )->assertNoContent();

    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonPath('totals.items_count', 0)
        ->assertJsonPath('totals.total', 0);
});

test('el servidor utiliza el precio real de la variante', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
        'unit_price' => 1,
        'subtotal' => 2,
        'total' => 2,
    ])->assertCreated()
        ->assertJsonPath('items.0.unit_price', 199)
        ->assertJsonPath('items.0.subtotal', 398)
        ->assertJsonPath('totals.total', 398);
});

test('agregar la misma variante acumula su cantidad', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 2,
    ])->assertCreated();

    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 3,
    ])->assertCreated()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.quantity', 5)
        ->assertJsonPath('totals.total', 995);
});

test('la cantidad acumulada no puede superar el stock', function () {
    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 15,
    ])->assertCreated();

    $this->postJson('/api/v1/cart/items', [
        'variant_id' => $this->variant->id,
        'qty' => 10,
    ])->assertConflict();

    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonPath('items.0.quantity', 15);
});