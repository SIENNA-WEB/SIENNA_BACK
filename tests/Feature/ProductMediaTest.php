<?php

use App\Models\Product;
use App\Models\ProductImage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    /** @var \Tests\TestCase $this */

    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);

    $this->product = Product::where('active', true)
        ->firstOrFail();
});

test('un producto sin imagenes devuelve el placeholder', function () {
    $this->getJson("/api/v1/products/{$this->product->id}")
        ->assertOk()
        ->assertJsonPath(
            'primary_image',
            asset('images/placeholder.svg')
        )
        ->assertJsonCount(0, 'images');
});

test('un producto devuelve la ruta de su imagen principal', function () {
    $path = 'products/test/main.webp';

    Storage::disk('public')->put($path, 'test-content');

    ProductImage::create([
        'product_id' => $this->product->id,
        'variant_id' => null,
        'path' => $path,
        'sort_order' => 0,
        'alt' => 'Imagen principal',
        'is_primary' => true,
    ]);

    $this->getJson("/api/v1/products/{$this->product->id}")
        ->assertOk()
        ->assertJsonPath(
            'primary_image',
            Storage::disk('public')->url($path)
        )
        ->assertJsonCount(1, 'images');
});

test('la galeria devuelve las imagenes en orden', function () {
    $images = [
        ['detail.webp', 2, false],
        ['main.webp', 0, true],
        ['side.webp', 1, false],
    ];

    foreach ($images as [$filename, $order, $primary]) {
        $path = "products/test/{$filename}";

        Storage::disk('public')->put($path, 'test-content');

        ProductImage::create([
            'product_id' => $this->product->id,
            'variant_id' => null,
            'path' => $path,
            'sort_order' => $order,
            'alt' => $filename,
            'is_primary' => $primary,
        ]);
    }

    $this->getJson("/api/v1/products/{$this->product->id}")
        ->assertOk()
        ->assertJsonCount(3, 'images')
        ->assertJsonPath('images.0.path', 'products/test/main.webp')
        ->assertJsonPath('images.1.path', 'products/test/side.webp')
        ->assertJsonPath('images.2.path', 'products/test/detail.webp');
});

test('una imagen inexistente devuelve el placeholder', function () {
    ProductImage::create([
        'product_id' => $this->product->id,
        'variant_id' => null,
        'path' => 'products/test/missing.webp',
        'sort_order' => 0,
        'alt' => 'Imagen inexistente',
        'is_primary' => true,
    ]);

    $this->getJson("/api/v1/products/{$this->product->id}")
        ->assertOk()
        ->assertJsonPath(
            'primary_image',
            asset('images/placeholder.svg')
        );
});

test('una imagen puede estar asociada a una variante', function () {
    $variant = $this->product->variants()->firstOrFail();

    $path = 'products/test/variant.webp';

    Storage::disk('public')->put($path, 'test-content');

    ProductImage::create([
        'product_id' => $this->product->id,
        'variant_id' => $variant->id,
        'path' => $path,
        'sort_order' => 0,
        'alt' => 'Imagen de variante',
        'is_primary' => true,
    ]);

    $this->getJson("/api/v1/products/{$this->product->id}")
        ->assertOk()
        ->assertJsonPath('images.0.variant_id', $variant->id);
});