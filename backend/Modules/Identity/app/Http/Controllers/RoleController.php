<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Helpers\AuditLog;
use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Identity\Exceptions\RoleStillInUse;
use Modules\Identity\Http\Requests\SaveRoleRequest;
use Modules\Identity\Http\Resources\RoleResource;
use Modules\Identity\Services\RoleCatalogService;
use Symfony\Component\HttpFoundation\Response;

final class RoleController extends Controller
{
    public function __construct(private readonly RoleCatalogService $catalogue) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success([
            'roles' => RoleResource::collection($this->catalogue->all()),
            'catalogue' => $this->catalogue->catalogue(),
        ]);
    }

    public function store(SaveRoleRequest $request): JsonResponse
    {
        $role = $this->catalogue->create((string) $request->validated('name'), $request->permissions());

        AuditLog::record('identity.role_created', [
            'role' => $role->name,
            'permissions' => $request->permissions(),
            'decided_by' => $request->user()?->getAuthIdentifier(),
        ]);

        return ApiResponse::success(['role' => RoleResource::make($role)], 'Role created.', Response::HTTP_CREATED);
    }

    public function update(SaveRoleRequest $request, Role $role): JsonResponse
    {
        $updated = $this->catalogue->update($role, (string) $request->validated('name'), $request->permissions());

        AuditLog::record('identity.role_updated', [
            'role' => $updated->name,
            'permissions' => $request->permissions(),
            'decided_by' => $request->user()?->getAuthIdentifier(),
        ]);

        return ApiResponse::success(['role' => RoleResource::make($updated)], 'Role updated.');
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        $name = $role->name;

        try {
            $this->catalogue->delete($role);
        } catch (RoleStillInUse $refusal) {
            return ApiResponse::error($refusal->getMessage(), Response::HTTP_CONFLICT);
        }

        AuditLog::record('identity.role_deleted', [
            'role' => $name,
            'decided_by' => $request->user()?->getAuthIdentifier(),
        ]);

        return ApiResponse::success(null, 'Role deleted.');
    }
}
