<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::query()
            ->where('email', $credentials['email'])
            ->first();

        if (! $user
            || ! Hash::check($credentials['password'], $user->password)
            || ! $user->is_active) {
            app(AuditService::class)->record(
                action: 'login_failed',
                module: 'seguridad',
                description: 'Intento fallido de inicio de sesión desde Android.',
                status: 'error',
                origin: 'android',
                actor: $user,
            );

            throw ValidationException::withMessages([
                'email' => ['Las credenciales no son válidas o la cuenta está inactiva.'],
            ]);
        }

        $token = $user->createToken($credentials['device_name'])->plainTextToken;

        app(AuditService::class)->record(
            action: 'login',
            module: 'seguridad',
            subject: $user,
            description: 'Inicio de sesión correcto desde Android.',
            origin: 'android',
            actor: $user,
        );

        return response()->json([
            'token' => $token,
            'user' => $this->serializeUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->user()->currentAccessToken()->delete();

        app(AuditService::class)->record(
            action: 'logout',
            module: 'seguridad',
            subject: $user,
            description: 'Cierre de sesión desde Android.',
            origin: 'android',
            actor: $user,
        );

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'organizacion_id' => $user->organizacion_id,
            'is_active' => $user->is_active,
        ];
    }
}
