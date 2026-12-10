<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Resources;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Role
 */
final class RoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'users_count' => $this->users_count ?? 0,
            'holders' => $this->holders ?? [],
            'permissions' => $this->permissions->pluck('name')->all(),
            'audit' => $this->auditTrail(),
        ];
    }
}
