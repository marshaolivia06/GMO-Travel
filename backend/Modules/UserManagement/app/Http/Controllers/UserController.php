<?php

declare(strict_types=1);

namespace Modules\UserManagement\Http\Controllers;

use App\Helpers\AuditLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\UserManagement\Repositories\UserRepository;

class UserController extends Controller
{
    public function __construct(
        private UserRepository $userRepository
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(
            $this->userRepository->getAll()
        );
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(
            $this->userRepository->findById($id)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'string',
                'email:filter',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
            ],
            'role' => [
                'required',
                'string',
                'exists:roles,name',
            ],
        ]);

        AuditLog::record('user-management.user_created', ['actor_id' => auth()->id(), 'email' => $validated['email'], 'role' => $validated['role']]);

        return response()->json([
            'message' => 'User created successfully.',
            'data' => $this->userRepository->createUser($validated),
        ], 201);
    }

    public function update(
        Request $request,
        int $id
    ): JsonResponse {
        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email:filter',
                'max:255',
                'unique:users,email,'.$id,
            ],
            'password' => [
                'sometimes',
                'nullable',
                'string',
                'min:8',
            ],
            'role' => [
                'sometimes',
                'required',
                'string',
                'exists:roles,name',
            ],
        ]);

        AuditLog::record('user-management.user_updated', ['actor_id' => auth()->id(), 'user_id' => $id]);

        return response()->json(
            $this->userRepository->updateUser($id, $validated)
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $user = $this->userRepository->findById($id);

        $this->userRepository->delete($user);

        AuditLog::record('user-management.user_deleted', ['actor_id' => auth()->id(), 'user_id' => $id]);

        return response()->json([
            'message' => 'User deleted successfully.',
        ]);
    }

    public function groupTripUsers(): JsonResponse
    {
        return response()->json(
            $this->userRepository->getGroupTripUsers()
        );
    }
}
