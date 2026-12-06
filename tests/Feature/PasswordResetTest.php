
<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('un usuario puede solicitar recuperar su contrasena', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => $user->email,
    ])->assertOk()
        ->assertJsonStructure(['message']);

    Notification::assertSentTo(
        $user,
        ResetPassword::class
    );

    $this->assertDatabaseHas('password_reset_tokens', [
        'email' => $user->email,
    ]);
});

test('la recuperacion no revela si un correo esta registrado', function () {
    Notification::fake();

    $user = User::factory()->create();

    $existing = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => $user->email,
    ])->assertOk();

    $unknown = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'inexistente@example.com',
    ])->assertOk();

    expect($existing->json())->toBe($unknown->json());

    $this->assertDatabaseMissing('password_reset_tokens', [
        'email' => 'inexistente@example.com',
    ]);
});

test('restablecer la contrasena actualiza las credenciales y revoca tokens', function () {
    $user = User::factory()->create();

    $user->createToken('Dispositivo 1');
    $user->createToken('Dispositivo 2');

    $token = Password::broker()->createToken($user);

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'NuevaPassword123!',
        'password_confirmation' => 'NuevaPassword123!',
    ])->assertOk();

    expect(
        Hash::check('NuevaPassword123!', $user->fresh()->password)
    )->toBeTrue();

    expect($user->tokens()->count())->toBe(0);

    $this->assertDatabaseMissing('password_reset_tokens', [
        'email' => $user->email,
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertUnauthorized();

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'NuevaPassword123!',
    ])->assertOk()
        ->assertJsonStructure(['token']);
});

test('un token de recuperacion invalido es rechazado', function () {
    $user = User::factory()->create();

    $originalPassword = $user->password;

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => $user->email,
        'token' => 'token-invalido',
        'password' => 'NuevaPassword123!',
        'password_confirmation' => 'NuevaPassword123!',
    ])->assertUnprocessable();

    expect($user->fresh()->password)->toBe($originalPassword);
});

test('un token de recuperacion expirado es rechazado', function () {
    $user = User::factory()->create();

    $originalPassword = $user->password;
    $token = Password::broker()->createToken($user);

    $broker = config('auth.defaults.passwords');
    $expiration = (int) config("auth.passwords.$broker.expire");

    $this->travel($expiration + 1)->minutes();

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'NuevaPassword123!',
        'password_confirmation' => 'NuevaPassword123!',
    ])->assertUnprocessable();

    expect($user->fresh()->password)->toBe($originalPassword);

    $this->travelBack();
});

test('un token de recuperacion no puede utilizarse dos veces', function () {
    $user = User::factory()->create();

    $token = Password::broker()->createToken($user);

    $data = [
        'email' => $user->email,
        'token' => $token,
        'password' => 'NuevaPassword123!',
        'password_confirmation' => 'NuevaPassword123!',
    ];

    $this->postJson('/api/v1/auth/reset-password', $data)
        ->assertOk();

    $data['password'] = 'OtraPassword456!';
    $data['password_confirmation'] = 'OtraPassword456!';

    $this->postJson('/api/v1/auth/reset-password', $data)
        ->assertUnprocessable();

    expect(
        Hash::check('NuevaPassword123!', $user->fresh()->password)
    )->toBeTrue();
});
