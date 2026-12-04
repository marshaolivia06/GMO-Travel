<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Helpers\AuditLog;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Identity\Http\Requests\LoginRequest;
use Modules\Identity\Http\Resources\UserResource;
use Modules\Identity\Services\AuthService;
use Modules\Identity\Services\LoginService;

final class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly LoginService $logins,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $outcome = $this->logins->attempt(
            $request,
            (string) $request->validated('identifier'),
            (string) $request->validated('password'),
        );

        $this->auth->startSession($request, $outcome->user);

        AuditLog::record('identity.login_succeeded', [
            'user_id' => $outcome->user->getKey(),
            'credential' => $outcome->credential->value,
            'ip' => $request->ip(),
        ]);

        return ApiResponse::success(['user' => $this->signedIn($outcome->user, $request)], 'Login successful.');
    }

    public function logout(Request $request): JsonResponse
    {
        $userId = $request->user()?->getAuthIdentifier();

        $this->auth->logout($request);

        AuditLog::record('identity.logout', [
            'user_id' => $userId,
            'ip' => $request->ip(),
        ]);

        return ApiResponse::success(null, 'Logout successful.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return $user instanceof User
            ? ApiResponse::success(['user' => $this->signedIn($user, $request)])
            : ApiResponse::error('Unauthenticated.', JsonResponse::HTTP_UNAUTHORIZED);
    }

    /**
     * @return array<string, mixed>
     */
    private function signedIn(User $user, Request $request): array
    {
        return UserResource::make($user->load('roles'))->resolve($request);
    }
}
