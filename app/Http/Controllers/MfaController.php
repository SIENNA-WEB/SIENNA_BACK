<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\MfaCredential;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use PragmaRX\Google2FA\Google2FA;

class MfaController extends Controller
{
    public function status(Request $request)
    {
        $credential = $request->user()->mfaCredential()->first();

        return response()->json([
            'enabled' => (bool) $credential?->enabled,
            'pending' => $credential !== null && !$credential->enabled,
        ])->header('Cache-Control', 'no-store');
    }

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

            $this->verifyTotpCode($credential, (string) $request->code);

            $codes = [];

            for ($i = 0; $i < 8; $i++) {
                $codes[] = Str::upper(Str::random(12));
            }

            $credential->update([
                'enabled' => true,
                'backup_codes_hashed' => array_map(
                    fn ($code) => Hash::make($code),
                    $codes
                ),
            ]);

            $currentToken = $user->currentAccessToken();
            if ($currentToken instanceof PersonalAccessToken) {
                $user->tokens()
                    ->where('id', '!=', $currentToken->getKey())
                    ->delete();
            } else {
                $user->tokens()->delete();
            }

            return $codes;
        });

        RateLimiter::clear('mfa:attempts:' . $user->id);

        return response()->json([
            'message' => 'MFA activado. Las demás sesiones fueron revocadas.',
            'enabled' => true,
            'recovery_codes' => $codes,
        ])->header('Cache-Control', 'no-store');
    }

    public function disable(Request $request)
    {
        $data = $request->validate([
            'password' => 'required|string',
            'code' => 'required|digits:6',
        ]);

        $user = $request->user();
        $this->limitAttempts($user->id);

        DB::transaction(function () use ($user, $data) {
            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                Hash::check($data['password'], $lockedUser->password),
                403
            );

            $credential = $lockedUser->mfaCredential()
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($credential->enabled, 409);

            $this->verifyTotpCode($credential, $data['code']);
            $credential->delete();
        }, 3);

        RateLimiter::clear('mfa:attempts:' . $user->id);

        return response()->json([
            'enabled' => false,
            'pending' => false,
        ])->header('Cache-Control', 'no-store');
    }

    public function regenerateRecoveryCodes(Request $request)
    {
        $data = $request->validate([
            'password' => 'required|string',
            'code' => 'required|digits:6',
        ]);

        $user = $request->user();
        $this->limitAttempts($user->id);

        $codes = DB::transaction(function () use ($user, $data) {
            $lockedUser = User::whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                Hash::check($data['password'], $lockedUser->password),
                403
            );

            $credential = $lockedUser->mfaCredential()
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($credential->enabled, 409);

            $this->verifyTotpCode($credential, $data['code']);

            $codes = [];
            for ($i = 0; $i < 8; $i++) {
                $codes[] = Str::upper(Str::random(12));
            }

            $credential->update([
                'backup_codes_hashed' => array_map(
                    fn ($code) => Hash::make($code),
                    $codes
                ),
            ]);

            return $codes;
        }, 3);

        RateLimiter::clear('mfa:attempts:' . $user->id);

        return response()->json([
            'recovery_codes' => $codes,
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
            RateLimiter::clear('mfa:attempts:' . $challenge['user_id']);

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

    private function verifyTotpCode(
        MfaCredential $credential,
        string $code
    ): void {
        $step = (new Google2FA())->verifyKeyNewer(
            $credential->totp_secret_encrypted,
            $code,
            $credential->last_used_step ?? 0,
            1
        );

        abort_if($step === false, 422);

        $credential->update([
            'last_used_step' => $step,
        ]);
    }
}