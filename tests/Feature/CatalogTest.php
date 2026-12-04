<?php

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);
});

test('el catalogo devuelve productos activos', function () {
    $response = $this->getJson('/api/v1/products');

    $response->assertOk()->assertJsonStructure([
        'items',
        'meta',
    ]);

    expect($response->json('items'))->not->toBeEmpty();

    foreach ($response->json('items') as $product) {
        expect((bool) $product['active'])->toBeTrue();
    }
});

test('el catalogo permite buscar productos por nombre', function () {

    $category = Category::where('name', 'Camisetas')
        ->firstOrFail();

    $response = $this->getJson(
        '/api/v1/products?search=camiseta'
    );

    $response->assertOk();

    expect($response->json('items'))->not->toBeEmpty();

    foreach ($response->json('items') as $product) {
        expect(strtolower($product['name']))
            ->toContain('camiseta');

        expect($product['category']['id'])
            ->toBe($category->id);
    }
});

test('el catalogo permite filtrar por categoria', function () {

    $category = Category::where('name', 'Camisetas')
        ->firstOrFail();

    $response = $this->getJson(
        "/api/v1/products?category={$category->id}"
    );

    $response->assertOk();

    expect($response->json('items'))->not->toBeEmpty();

    foreach ($response->json('items') as $product) {
        expect($product['category']['id'])
            ->toBe($category->id);
    }
});

test('el catalogo permite filtrar por talla y color', function () {
    $response = $this->getJson(
        '/api/v1/products?size=M&color=Negro'
    );

    $response->assertOk();

    expect($response->json('items'))->not->toBeEmpty();

    foreach ($response->json('items') as $product) {
        expect($product['variants'])->not->toBeEmpty();

        foreach ($product['variants'] as $variant) {
            expect($variant['size'])->toBe('M');
            expect($variant['color'])->toBe('Negro');
        }
    }
});

test('el catalogo permite filtrar por precio', function () {
    $response = $this->getJson(
        '/api/v1/products?min_price=100&max_price=500'
    );

    $response->assertOk();

    expect($response->json('items'))->not->toBeEmpty();

    foreach ($response->json('items') as $product) {
        foreach ($product['variants'] as $variant) {
            expect((float) $variant['price'])
                ->toBeGreaterThanOrEqual(100)
                ->toBeLessThanOrEqual(500);
        }
    }
});

test('el catalogo rechaza un rango de precios invalido', function () {
    $this->getJson(
        '/api/v1/products?min_price=500&max_price=100'
    )->assertUnprocessable()
        ->assertJsonValidationErrors(['max_price']);
});

test('el catalogo permite paginar productos', function () {
    $this->getJson('/api/v1/products?per_page=2&page=1')
        ->assertOk()
        ->assertJsonCount(2, 'items');
});

test('se puede consultar el detalle de un producto activo', function () {
    $product = Product::where('active', true)->firstOrFail();

    $this->getJson("/api/v1/products/{$product->id}")
        ->assertOk()
        ->assertJsonPath('id', $product->id)
        ->assertJsonStructure([
            'id',
            'name',
            'category',
            'images',
            'primary_image',
            'variants',
        ]);
});

test('un producto inexistente devuelve 404', function () {
    $this->getJson('/api/v1/products/999999')
        ->assertNotFound();
});

test('un producto inactivo no puede consultarse', function () {
    $product = Product::where('active', false)->firstOrFail();

    $this->getJson("/api/v1/products/{$product->id}")
        ->assertNotFound();
});
