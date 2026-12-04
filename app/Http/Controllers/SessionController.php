<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function index(Request $request)
    {
        $currentId = $request->user()
            ->currentAccessToken()->id;

        $sessions = $request->user()
            ->tokens()
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->latest('last_used_at')
            ->get()
            ->map(function ($token) use ($currentId) {
                return [
                    'id' => $token->id,
                    'device_name' => $token->name,
                    'last_used_at' => $token->last_used_at,
                    'created_at' => $token->created_at,
                    'expires_at' => $token->expires_at,
                    'current' => $token->id === $currentId,
                ];
            });

        return response()->json([
            'items' => $sessions,
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $token = $request->user()
            ->tokens()
            ->findOrFail($id);

        $token->delete();

        return response()->noContent();
    }

    public function destroyOthers(Request $request)
    {
        $currentId = $request->user()
            ->currentAccessToken()->id;

        $request->user()
            ->tokens()
            ->where('id', '!=', $currentId)
            ->delete();

        return response()->noContent();
    }
}