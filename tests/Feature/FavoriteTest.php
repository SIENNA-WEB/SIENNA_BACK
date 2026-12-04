<?php

use App\Models\User;
use App\Models\Product;
use App\Models\Favorite;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    /** @var \Tests\TestCase $this */

    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);

    $this->customer = User::factory()->create();

    $this->product = Product::where('active', true)
        ->firstOrFail();

    Sanctum::actingAs($this->customer);
});

test('un cliente puede consultar sus favoritos vacios', function () {
    $this->getJson('/api/v1/favorites')
        ->assertOk()
        ->assertJsonCount(0, 'items');
});

test('un cliente puede agregar un favorito', function () {
    $this->postJson('/api/v1/favorites', [
        'product_id' => $this->product->id,
    ])->assertCreated();

    $this->assertDatabaseHas('favorites', [
        'user_id' => $this->customer->id,
        'product_id' => $this->product->id,
    ]);
});

test('agregar el mismo favorito no genera duplicados', function () {
    $data = [
        'product_id' => $this->product->id,
    ];

    $this->postJson('/api/v1/favorites', $data)
        ->assertCreated();

    $this->postJson('/api/v1/favorites', $data)
        ->assertOk();

    expect(
        Favorite::where('user_id', $this->customer->id)
            ->where('product_id', $this->product->id)
            ->count()
    )->toBe(1);
});

test('un cliente puede eliminar un favorito propio', function () {
    $response = $this->postJson('/api/v1/favorites', [
        'product_id' => $this->product->id,
    ])->assertCreated();

    $id = $response->json('id');

    $this->deleteJson("/api/v1/favorites/{$id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('favorites', [
        'id' => $id,
    ]);
});

test('los favoritos estan aislados entre clientes', function () {
    $this->postJson('/api/v1/favorites', [
        'product_id' => $this->product->id,
    ])->assertCreated();

    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/favorites')
        ->assertOk()
        ->assertJsonCount(0, 'items');
});

test('un cliente no puede eliminar un favorito ajeno', function () {
    $response = $this->postJson('/api/v1/favorites', [
        'product_id' => $this->product->id,
    ])->assertCreated();

    $id = $response->json('id');

    Sanctum::actingAs(User::factory()->create());

    $this->deleteJson("/api/v1/favorites/{$id}")
        ->assertForbidden();

    $this->assertDatabaseHas('favorites', [
        'id' => $id,
    ]);
});

test('no se puede agregar un producto inactivo a favoritos', function () {
    $product = Product::where('active', false)
        ->firstOrFail();

    $this->postJson('/api/v1/favorites', [
        'product_id' => $product->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['product_id']);
});

test('no se puede agregar un producto inexistente a favoritos', function () {
    $this->postJson('/api/v1/favorites', [
        'product_id' => 999999,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['product_id']);
});

test('los favoritos permanecen despues de cerrar e iniciar sesion', function () {
    $user = User::factory()->create([
        'password' => 'SiennaTest123!',
    ]);

    $this->app['auth']->forgetGuards();

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'SiennaTest123!',
    ])->assertOk();

    $token = $login->json('token');

    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->postJson('/api/v1/favorites', [
            'product_id' => $this->product->id,
        ])->assertCreated();

    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    $this->app['auth']->forgetGuards();

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'SiennaTest123!',
    ])->assertOk();

    $newToken = $login->json('token');

    expect($newToken)->not->toBe($token);

    $this->app['auth']->forgetGuards();

    $this->withToken($newToken)
        ->getJson('/api/v1/favorites')
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath(
            'items.0.product_id',
            $this->product->id
        );
});