<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
final class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'auth_source' => $this->auth_source->value,
            'auth_source_label' => $this->auth_source->label(),
            'title' => $this->title,
            'department' => $this->directory_department,
            'status' => $this->status()->value,
            'roles' => $this->getRoleNames()->all(),
            'permissions' => $this->getAllPermissions()->pluck('name')->all(),
            'audit' => $this->auditTrail(),
        ];
    }
}
