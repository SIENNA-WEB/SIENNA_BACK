<?php

use App\Models\User;
use App\Models\Role;
use App\Models\Variant;
use App\Models\Inventory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');

    $this->seed(DatabaseSeeder::class);

    $this->customer = User::factory()->create();

    $this->admin = User::factory()->create([
        'role_id' => Role::where('name', 'admin')->firstOrFail()->id,
        'active' => true,
    ]);

    $this->variant = Variant::where('sku', 'CAM-S-BLA')->firstOrFail();
});

test('E2E ajuste administrativo actualiza disponibilidad e historial', function () {
    Sanctum::actingAs($this->admin);

    $this->patchJson("/api/v1/admin/inventory/{$this->variant->id}", [
        'stock' => 25,
        'reason' => 'Ajuste QA',
    ])->assertOk()
        ->assertJsonFragment([
            'stock' => 25,
            'available' => 25,
        ]);

    $this->getJson("/api/v1/admin/inventory/{$this->variant->id}/movements")
        ->assertOk()
        ->assertJsonFragment([
            'movement_type' => 'adjustment_in',
            'quantity' => 5,
        ]);

    $this->assertDatabaseHas('inventory_movements', [
        'user_id' => $this->admin->id,
        'quantity' => 5,
    ]);

    Sanctum::actingAs($this->customer);

    $this->getJson("/api/v1/variants/{$this->variant->id}/availability")
        ->assertOk()
        ->assertJsonFragment(['stock' => 25]);
});

test('no permite reducir inventario por debajo de las reservas', function () {
    Inventory::where('variant_id', $this->variant->id)
        ->update(['reserved' => 5]);

    Sanctum::actingAs($this->admin);

    $this->patchJson("/api/v1/admin/inventory/{$this->variant->id}", [
        'stock' => 3,
        'reason' => 'Ajuste invalido QA',
    ])->assertStatus(409);

    $this->assertDatabaseHas('inventories', [
        'variant_id' => $this->variant->id,
        'stock' => 20,
        'reserved' => 5,
    ]);
});

test('cambiar el rol de un usuario revoca sus sesiones', function () {
    $this->customer->createToken('Sesion QA');

    Sanctum::actingAs($this->admin);

    $this->patchJson("/api/v1/admin/users/{$this->customer->id}/role", [
        'role' => 'employee',
    ])->assertOk();

    expect($this->customer->fresh()->role->name)->toBe('employee');
    expect($this->customer->tokens()->count())->toBe(0);
});

test('desactivar un usuario revoca sus sesiones', function () {
    $this->customer->createToken('Sesion QA');

    Sanctum::actingAs($this->admin);

    $this->patchJson("/api/v1/admin/users/{$this->customer->id}/status", [
        'active' => false,
    ])->assertOk();

    expect((bool) $this->customer->fresh()->active)->toBeFalse();
    expect($this->customer->tokens()->count())->toBe(0);
});

test('administrador no puede cambiar su rol ni desactivarse', function () {
    Sanctum::actingAs($this->admin);

    $this->patchJson("/api/v1/admin/users/{$this->admin->id}/role", [
        'role' => 'customer',
    ])->assertForbidden();

    $this->patchJson("/api/v1/admin/users/{$this->admin->id}/status", [
        'active' => false,
    ])->assertForbidden();

    expect($this->admin->fresh()->role->name)->toBe('admin');
    expect((bool) $this->admin->fresh()->active)->toBeTrue();
});

test('usuario consulta sus sesiones y no las de otro usuario', function () {
    $current = $this->customer->createToken('Actual');
    $this->customer->createToken('Secundaria');
    $foreign = $this->admin->createToken('Ajena');

    $this->withToken($current->plainTextToken)
        ->getJson('/api/v1/auth/sessions')
        ->assertOk()
        ->assertJsonCount(2, 'items')
        ->assertJsonFragment([
            'id' => $current->accessToken->id,
            'current' => true,
        ])
        ->assertJsonMissing([
            'id' => $foreign->accessToken->id,
        ]);
});

test('usuario puede revocar una sesion propia pero no una ajena', function () {
    $current = $this->customer->createToken('Actual');
    $secondary = $this->customer->createToken('Secundaria');
    $foreign = $this->admin->createToken('Ajena');

    $this->withToken($current->plainTextToken)
        ->deleteJson("/api/v1/auth/sessions/{$foreign->accessToken->id}")
        ->assertNotFound();

    app('auth')->forgetGuards();

    $this->withToken($current->plainTextToken)
        ->deleteJson("/api/v1/auth/sessions/{$secondary->accessToken->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $secondary->accessToken->id,
    ]);

    $this->assertDatabaseHas('personal_access_tokens', [
        'id' => $foreign->accessToken->id,
    ]);
});

test('cerrar otras sesiones conserva la sesion actual', function () {
    $current = $this->customer->createToken('Actual');

    $this->customer->createToken('Secundaria');
    $this->customer->createToken('Tercera');

    $this->withToken($current->plainTextToken)
        ->deleteJson('/api/v1/auth/sessions/others')
        ->assertNoContent();

    expect($this->customer->tokens()->count())->toBe(1);

    $this->assertDatabaseHas('personal_access_tokens', [
        'id' => $current->accessToken->id,
    ]);
});