<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Helpers\AuditLog;
use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService)
    {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        AuditLog::record('auth.login', [
            'actor_id' => $result['user']['id'] ?? null,
            'actor_email' => $result['user']['email'] ?? null,
        ]);

        return response()->json([
            'message' => 'Login successful.',
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => $result['user'],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->authService->userPayload($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        AuditLog::record('auth.logout', ['actor_id' => $request->user()?->id]);

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }
}
