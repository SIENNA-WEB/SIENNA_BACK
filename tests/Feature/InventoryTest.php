<?php

use App\Models\Variant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);
});

test('una variante con existencias aparece disponible', function () {
    $variant = Variant::where('sku', 'CAM-S-BLA')
        ->firstOrFail();

    $this->getJson(
        "/api/v1/variants/{$variant->id}/availability"
    )->assertOk()
        ->assertJsonPath('available', true)
        ->assertJsonPath('stock', 20)
        ->assertJsonPath('status', 'available');
});

test('una variante sin existencias aparece agotada', function () {
    $variant = Variant::where('sku', 'CAM-M-NEG')
        ->firstOrFail();

    $this->getJson(
        "/api/v1/variants/{$variant->id}/availability"
    )->assertOk()
        ->assertJsonPath('available', false)
        ->assertJsonPath('stock', 0)
        ->assertJsonPath('status', 'out_of_stock');
});

test('las reservas reducen el inventario disponible', function () {
    $variant = Variant::where('sku', 'CAM-S-BLA')
        ->firstOrFail();

    $variant->inventory()->update([
        'stock' => 20,
        'reserved' => 5,
    ]);

    $this->getJson(
        "/api/v1/variants/{$variant->id}/availability"
    )->assertOk()
        ->assertJsonPath('stock', 15)
        ->assertJsonPath('available', true);
});

test('una variante inexistente devuelve 404', function () {
    $this->getJson('/api/v1/variants/999999/availability')
        ->assertNotFound();
});

test('una variante de un producto inactivo no es visible', function () {
    $variant = Variant::whereHas('product', function ($query) {
        $query->where('active', false);
    })->firstOrFail();

    $this->getJson(
        "/api/v1/variants/{$variant->id}/availability"
    )->assertNotFound();
});