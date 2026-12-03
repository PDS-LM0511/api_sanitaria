<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        return $this->respond(function () use ($request): JsonResponse {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
                'peso' => ['nullable', 'numeric', 'between:1,500'],
                'altura' => ['nullable', 'numeric', 'between:30,250'],
                'alergias' => ['nullable', 'array'],
                'alergias.*' => ['string', 'max:100'],
            ]);

            $user = User::query()->create([
                ...$validated,
                'role' => 'paciente',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Paciente registrado correctamente.',
                'data' => $user,
            ], JsonResponse::HTTP_CREATED);
        });
    }

    public function login(Request $request): JsonResponse
    {
        return $this->respond(function () use ($request): JsonResponse {
            $validated = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);

            $user = User::query()->where('email', $validated['email'])->first();

            if ($user === null || ! Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Las credenciales no son válidas.',
                    'data' => null,
                ], JsonResponse::HTTP_UNAUTHORIZED);
            }

            $plainTextToken = Str::random(64);
            $user->apiTokens()->create([
                'name' => 'postman',
                'token_hash' => hash('sha256', $plainTextToken),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Inicio de sesión correcto.',
                'data' => [
                    'token' => $plainTextToken,
                    'token_type' => 'Bearer',
                    'user' => $user,
                ],
            ]);
        });
    }
}
