<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('el estado mfa distingue entre no configurado y pendiente', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/auth/mfa/status')
        ->assertOk()
        ->assertExactJson([
            'enabled' => false,
            'pending' => false,
        ]);

    $this->withToken($token)
        ->postJson('/api/v1/auth/mfa/setup', [
            'password' => 'password',
        ])
        ->assertOk()
        ->assertJsonStructure(['secret', 'otpauth_url']);

    $this->withToken($token)
        ->getJson('/api/v1/auth/mfa/status')
        ->assertOk()
        ->assertExactJson([
            'enabled' => false,
            'pending' => true,
        ]);
});

test('configurar mfa requiere la contraseña actual', function () {
    $user = User::factory()->create([
        'password' => Hash::make('Correcta123!'),
    ]);
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/auth/mfa/setup', [
            'password' => 'incorrecta',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('mfa_credentials', [
        'user_id' => $user->id,
    ]);
});
