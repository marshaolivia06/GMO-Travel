<?php

declare(strict_types=1);

namespace Modules\UserManagement\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Modules\MasterManagement\Models\Department;
use Modules\MasterManagement\Models\Section;
use Modules\UserManagement\Models\User;
use Spatie\Permission\Models\Role;

class UserRepository
{
    public function getAll(): Collection
    {
        return User::with(['roles.permissions'])
            ->where('status', 1)
            ->latest()
            ->get();
    }

    public function findById(int $id): User
    {
        return User::with('roles.permissions')
            ->where('status', 1)
            ->findOrFail($id);
    }

    public function findUserById(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function findWithRolesById(int $id): ?User
    {
        return User::with('roles')->find($id);
    }

    /** @param array<int, int> $ids @return Collection<int, User> */
    public function findByIds(array $ids): Collection
    {
        return User::query()->whereIn('id', $ids)->get();
    }

    /** @param array<int, int> $ids */
    public function findActiveByIds(array $ids): Collection
    {
        return User::query()
            ->whereIn('id', $ids)
            ->where('status', 1)
            ->get();
    }

    /** @param array<int, int> $ids @return Collection<int, User> */
    public function findActiveByIdsIndexed(array $ids): Collection
    {
        return $this->findActiveByIds($ids)->keyBy('id');
    }

    /** @return Collection<int, User> */
    public function groupTripCandidateUsers(): Collection
    {
        return User::query()
            ->with('roles:id,name')
            ->where('status', 1)
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'Admin'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    /** @return array<int, string> */
    public function activeEmailsByRoleName(string $roleName): array
    {
        return User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', $roleName))
            ->where('status', 1)
            ->pluck('email')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function createUser(array $data): User
    {
        $role = Role::where('name', $data['role'])
            ->where('guard_name', 'web')
            ->firstOrFail();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'status' => 1,
        ]);

        $user->assignRole($role);

        return $user->fresh()->load('roles.permissions');
    }

    public function updateUser(int $id, array $data): User
    {
        $user = $this->findById($id);

        if (isset($data['password']) && $data['password'] !== '') {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        if (isset($data['role'])) {
            $role = Role::where('name', $data['role'])
                ->where('guard_name', 'web')
                ->firstOrFail();

            unset($data['role']);

            $user->update($data);
            $user->syncRoles([$role]);

            return $user->fresh()->load('roles.permissions');
        }

        $user->update($data);

        return $user->fresh()->load('roles.permissions');
    }

    public function delete(User $user): bool
    {
        return $user->update([
            'status' => 0,
        ]);
    }

    public function getGroupTripUsers(): Collection
    {
        $users = User::with('roles.permissions')
            ->where('status', 1)
            ->whereHas('roles', function ($query) {
                $query->whereIn('name', [
                    'Sect Head',
                    'Dept Head',
                    'Div Head',
                ]);
            })
            ->latest()
            ->get();

        $userIds = $users->pluck('id');

        $sections = Section::with('department:id,name')
            ->where('status', 1)
            ->whereIn('section_head_id', $userIds)
            ->get()
            ->keyBy('section_head_id');

        return $users->map(function (User $user) use ($sections) {
            $roles = $user->getRoleNames();

            if ($roles->contains('Div Head')) {
                $user->setAttribute('section_name', null);
                $user->setAttribute('department_name', null);
                $user->setAttribute('department_id', null);

                return $user;
            }

            if ($roles->contains('Sect Head')) {
                $section = $sections->get($user->id);

                $user->setAttribute('section_name', $section?->name);
                $user->setAttribute(
                    'department_name',
                    $section?->department?->name
                );
                $user->setAttribute(
                    'department_id',
                    $section?->department_id
                );

                return $user;
            }

            $department = Department::query()
                ->where('status', 1)
                ->where('dept_head_id', $user->id)
                ->first();

            $user->setAttribute('section_name', null);
            $user->setAttribute('department_name', $department?->name);
            $user->setAttribute('department_id', $department?->id);

            return $user;
        });
    }
}
