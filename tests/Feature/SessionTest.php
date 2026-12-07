<?php

use App\Models\User;

test('un token expirado no permite acceder a la API', function () {
    $user = User::factory()->create();

    $token = $user->createToken(
        'expired', ['*'], now()->subMinute()
    );

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});

test('un usuario puede consultar sus sesiones vigentes', function () {
    $user = User::factory()->create();

    $current = $user->createToken('current');
    $other = $user->createToken('other');

    $user->createToken(
        'expired', ['*'], now()->subMinute()
    );

    $this->withToken($current->plainTextToken)
        ->getJson('/api/v1/auth/sessions')
        ->assertOk()
        ->assertJsonCount(2, 'items')
        ->assertJsonFragment([
            'id' => $current->accessToken->id,
            'current' => true,
        ])
        ->assertJsonFragment([
            'id' => $other->accessToken->id,
            'current' => false,
        ])
        ->assertJsonMissingPath('items.0.token')
        ->assertJsonMissingPath('items.1.token');
});

test('un usuario puede revocar otra sesion propia', function () {
    $user = User::factory()->create();

    $current = $user->createToken('current');
    $other = $user->createToken('other');

    $this->withToken($current->plainTextToken)
        ->deleteJson('/api/v1/auth/sessions/'.$other->accessToken->id)
        ->assertNoContent();

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $other->accessToken->id,
    ]);

    $this->app['auth']->forgetGuards();

    $this->withToken($other->plainTextToken)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});

test('un usuario no puede revocar una sesion ajena', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $current = $user->createToken('current');
    $foreign = $other->createToken('foreign');

    $this->withToken($current->plainTextToken)
        ->deleteJson('/api/v1/auth/sessions/'.$foreign->accessToken->id)
        ->assertNotFound();

    $this->assertDatabaseHas('personal_access_tokens', [
        'id' => $foreign->accessToken->id,
    ]);
});

test('cerrar otras sesiones conserva la sesion actual', function () {
    $user = User::factory()->create();

    $current = $user->createToken('current');
    $other = $user->createToken('other');

    $this->withToken($current->plainTextToken)
        ->deleteJson('/api/v1/auth/sessions/others')
        ->assertNoContent();

    $this->assertDatabaseHas('personal_access_tokens', [
        'id' => $current->accessToken->id,
    ]);

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $other->accessToken->id,
    ]);

    $this->app['auth']->forgetGuards();

    $this->withToken($current->plainTextToken)
        ->getJson('/api/v1/auth/me')
        ->assertOk();
});
