<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use App\Enums\PermissionName;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9][a-z0-9 _-]*$/i',
                Rule::unique('roles', 'name')->ignore($role instanceof Role ? $role->getKey() : null),
            ],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::enum(PermissionName::class)],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return array_map('strval', (array) $this->validated('permissions'));
    }
}
