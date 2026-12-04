<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class MfaController extends Controller
{
    public function setup(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $user = $request->user();

        abort_unless(
            Hash::check($request->password, $user->password),
            403
        );

        $google2fa = new Google2FA();

        $secret = DB::transaction(function () use ($user, $google2fa) {

            User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $credential = $user->mfaCredential()->first();

            abort_if($credential?->enabled, 409);

            $secret = $google2fa->generateSecretKey(32);

            $user->mfaCredential()->updateOrCreate([], [
                'totp_secret_encrypted' => $secret,
                'enabled' => false,
                'backup_codes_hashed' => null,
                'last_used_step' => null,
            ]);

            return $secret;
        });

        return response()->json([
            'secret' => $secret,
            'otpauth_url' => $google2fa->getQRCodeUrl(
                'Sienna',
                $user->email,
                $secret
            ),
        ])->header('Cache-Control', 'no-store');
    }

    public function confirm(Request $request)
    {
        $request->validate([
            'code' => 'required|digits:6',
        ]);

        $user = $request->user();

        $this->limitAttempts($user->id);

        $codes = DB::transaction(function () use ($user, $request) {

            $credential = $user->mfaCredential()
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($credential->enabled, 409);

            $google2fa = new Google2FA();

            $step = $google2fa->verifyKeyNewer(
                $credential->totp_secret_encrypted,
                (string) $request->code,
                0,
                1
            );

            abort_if($step === false, 422);

            $codes = [];

            for ($i = 0; $i < 8; $i++) {
                $codes[] = Str::upper(Str::random(12));
            }

            $credential->update([
                'enabled' => true,
                'last_used_step' => $step,
                'backup_codes_hashed' => array_map(
                    fn ($code) => Hash::make($code),
                    $codes
                ),
            ]);

            $user->tokens()->delete();

            return $codes;
        });

        return response()->json([
            'message' => 'MFA activado. Inicia sesión nuevamente.',
            'backup_codes' => $codes,
        ])->header('Cache-Control', 'no-store');
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'challenge' => 'required|string|max:100',
            'code' => 'required|string|max:20',
        ]);

        $key = 'mfa:challenge:' . hash(
            'sha256',
            $data['challenge']
        );

        $lock = Cache::lock($key . ':lock', 30);

        abort_unless($lock->get(), 429);

        try {
            $challenge = Cache::get($key);

            abort_unless($challenge, 401);

            $this->limitAttempts($challenge['user_id']);

            $result = DB::transaction(function () use ($challenge, $data) {

                $user = User::whereKey($challenge['user_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    $user->active &&
                    hash_equals(
                        $challenge['password_fingerprint'],
                        hash('sha256', $user->password)
                    ),
                    401
                );

                $credential = $user->mfaCredential()
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless($credential->enabled, 401);

                $code = $data['code'];

                if (preg_match('/^\d{6}$/', $code)) {

                    $google2fa = new Google2FA();

                    $step = $google2fa->verifyKeyNewer(
                        $credential->totp_secret_encrypted,
                        $code,
                        $credential->last_used_step ?? 0,
                        1
                    );

                    abort_if($step === false, 401);

                    $credential->update([
                        'last_used_step' => $step,
                    ]);

                } else {

                    $codes = $credential->backup_codes_hashed ?? [];

                    $matched = false;

                    foreach ($codes as $index => $hash) {
                        if (Hash::check(strtoupper($code), $hash)) {
                            unset($codes[$index]);
                            $matched = true;
                            break;
                        }
                    }

                    abort_unless($matched, 401);

                    $credential->update([
                        'backup_codes_hashed' => array_values($codes),
                    ]);
                }

                $token = $user->createToken(
                    $challenge['device_name'],
                    ['*'],
                    now()->addDay()
                )->plainTextToken;

                $user->loadMissing('role');

                return [
                    'message' => 'Inicio de sesión exitoso.',
                    'token' => $token,
                    'token_type' => 'Bearer',
                    'user' => [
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
                    ],
                ];
            }, 3);

            Cache::forget($key);

            return response()->json($result)
                ->header('Cache-Control', 'no-store');

        } finally {
            $lock->release();
        }
    }

    private function limitAttempts(int $userId): void
    {
        $key = 'mfa:attempts:' . $userId;

        abort_if(
            RateLimiter::tooManyAttempts($key, 5),
            429
        );

        RateLimiter::hit($key, 300);
    }
}