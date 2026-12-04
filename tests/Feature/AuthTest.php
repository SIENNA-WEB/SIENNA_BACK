<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('un cliente puede registrarse correctamente', function () {
    $this->seed(\Database\Seeders\RoleSeeder::class);

    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Cliente',
        'last_name' => 'Prueba',
        'email' => 'registro@example.com',
        'password' => 'SiennaTest123!',
        'password_confirmation' => 'SiennaTest123!',
    ]);

    $response->assertCreated()
        ->assertJsonPath('user.email', 'registro@example.com')
        ->assertJsonPath('user.role', 'customer');

    $this->assertDatabaseHas('users', [
        'email' => 'registro@example.com',
    ]);
});

test('un usuario puede iniciar sesion correctamente', function () {
    $user = User::factory()->create([
        'password' => Hash::make('SiennaTest123!'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'SiennaTest123!',
    ])->assertOk()
        ->assertJsonStructure([
            'message',
            'token',
            'token_type',
            'user',
        ])
        ->assertJsonPath('user.email', $user->email);
});

test('una contraseña incorrecta devuelve 401', function () {
    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'incorrecta',
    ])->assertUnauthorized();
});

test('un usuario inactivo no puede iniciar sesion', function () {
    $user = User::factory()->create([
        'active' => false,
        'password' => Hash::make('SiennaTest123!'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'SiennaTest123!',
    ])->assertUnauthorized();
});

test('el registro rechaza datos invalidos', function () {
    $this->postJson('/api/v1/auth/register', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'name',
            'last_name',
            'email',
            'password',
        ]);
});

test('un invitado no puede consultar su perfil', function () {
    $this->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});

test('un usuario puede consultar su perfil', function () {
    $user = User::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('id', $user->id)
        ->assertJsonPath('role', 'customer')
        ->assertJsonMissingPath('password');
});

test('cerrar sesion elimina el token actual', function () {
    $user = User::factory()->create();

    $token = $user->createToken('test');

    $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $token->accessToken->id,
    ]);
});

test('un token revocado no permite volver a acceder', function () {
    $user = User::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk();

    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});

test('cerrar una sesion no elimina las otras sesiones', function () {
    $user = User::factory()->create();

    $firstToken = $user->createToken('device-one');
    $secondToken = $user->createToken('device-two');

    $this->withToken($firstToken->plainTextToken)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $firstToken->accessToken->id,
    ]);

    $this->assertDatabaseHas('personal_access_tokens', [
        'id' => $secondToken->accessToken->id,
    ]);

    $this->app['auth']->forgetGuards();

    $this->withToken($secondToken->plainTextToken)
        ->getJson('/api/v1/auth/me')
        ->assertOk();
});