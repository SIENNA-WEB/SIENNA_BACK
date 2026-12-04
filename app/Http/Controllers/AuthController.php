<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $role = Role::where('name', 'customer')->firstOrFail();

        $user = new User($request->validated());

        $user->password = Hash::make($request->password);
        $user->role()->associate($role);
        $user->active = true;

        $user->save();

        return response()->json([
            'message' => 'Usuario registrado correctamente.',
            'user' => $this->userData($user),
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (
            ! $user ||
            ! Hash::check($request->password, $user->password) ||
            ! $user->active
        ) {
            return response()->json([
                'message' => 'Credenciales incorrectas.',
            ], 401);
        }

        $deviceName = $request->validated('device_name') ?? 'Dispositivo desconocido';

        if ($user->mfaCredential?->enabled) {

            $challenge = Str::random(64);

            Cache::put(
                'mfa:challenge:' . hash('sha256', $challenge),
                [
                    'user_id' => $user->id,
                    'device_name' => $request->validated('device_name')
                        ?? 'Dispositivo desconocido',
                    'password_fingerprint' => hash(
                        'sha256',
                        $user->password
                    ),
                ],
                now()->addMinutes(5)
            );

            return response()->json([
                'message' => 'Se requiere autenticación multifactor.',
                'mfa_required' => true,
                'challenge' => $challenge,
                'expires_in' => 300,
            ], 200)->header('Cache-Control', 'no-store');
        }

        $token = $user->createToken(
            $deviceName,
            ['*'],
            now()->addDay()
        )->plainTextToken;

        return response()->json([
            'message' => 'Inicio de sesión exitoso.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userData($user),
        ], 200);
    }

    public function me(Request $request)
    {
        return response()->json(
            $this->userData($request->user()),
            200
        );
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $request->user();

        $user->update($request->validated());

        return response()->json(
            $this->userData($user->refresh()),
            200
        );
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function userData(User $user): array
    {
        $user->loadMissing('role');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'last_name' => $user->last_name,
            'second_last_name' => $user->second_last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role->name,
            'permissions' => json_decode(
                $user->role->permissions ?? '[]',
                true
            ) ?? [],
            'active' => $user->active,
        ];
    }
}
