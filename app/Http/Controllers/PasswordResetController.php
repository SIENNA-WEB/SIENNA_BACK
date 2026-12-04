<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function forgot(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|string|email|max:50',
        ]);

        Password::sendResetLink([
            'email' => $data['email'],
            'active' => true,
        ]);

        return response()->json([
            'message' => 'Si existe una cuenta asociada al correo, recibirás instrucciones para recuperar tu contraseña.',
        ]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|string|email|max:50',
            'token' => 'required|string|max:255',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);

        $status = DB::transaction(function () use ($data) {

            User::where('email', $data['email'])
                ->lockForUpdate()
                ->first();

            return Password::reset([
                ...$data,
                'active' => true,
            ], function (User $user, string $password) {

                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();

                DB::table('sessions')
                    ->where('user_id', $user->id)
                    ->delete();
            });
        }, 3);

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'El enlace de recuperación es inválido o ha expirado.',
            ], 422);
        }

        return response()->json([
            'message' => 'Contraseña actualizada correctamente.',
        ]);
    }
}