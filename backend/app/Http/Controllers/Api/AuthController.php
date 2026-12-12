<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);
        } catch (ValidationException $e) {
            Log::warning('Validasi permintaan login gagal', [
                'event' => 'auth.validation_failed',
                'actor_user_id' => null,
                'action' => 'login',
                'invalid_fields' => array_keys($e->errors()),
                'reason' => 'Format kredensial login tidak valid',
            ]);

            throw $e;
        }

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            Log::warning('Autentikasi pengguna gagal', [
                'event' => 'auth.login_failed',
                'actor_user_id' => $user?->id,
                'action' => 'login',
                'reason' => 'Kredensial tidak cocok dengan data akun',
            ]);

            return response()->json([
                'message' => 'Kredensial login tidak valid.',
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        Log::info('Autentikasi pengguna berhasil', [
            'event' => 'auth.login_succeeded',
            'actor_user_id' => $user->id,
            'action' => 'login',
            'reason' => 'Kredensial valid dan sesi token diterbitkan',
        ]);

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ], 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $request->user()->currentAccessToken()?->delete();

        Log::info('Pengguna melakukan logout', [
            'event' => 'auth.logout',
            'actor_user_id' => $userId,
            'action' => 'logout',
            'reason' => 'Token akses saat ini dicabut atas permintaan pengguna',
        ]);

        return response()->json([
            'message' => 'Logout berhasil.',
        ], 200);
    }
}
