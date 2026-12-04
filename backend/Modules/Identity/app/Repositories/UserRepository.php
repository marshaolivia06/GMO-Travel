<?php

declare(strict_types=1);

namespace Modules\Identity\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class UserRepository implements UserRepositoryInterface
{
    public function findByIdentifier(string $identifier): ?User
    {
        $needle = mb_strtolower(trim($identifier));

        return User::query()
            ->where(static fn (Builder $query) => $query
                ->whereRaw('lower(username) = ?', [$needle])
                ->orWhereRaw('lower(email) = ?', [$needle]))
            ->first();
    }

    public function create(array $attributes): User
    {
        return User::query()->create($attributes);
    }

    public function update(User $user, array $attributes): User
    {
        $user->forceFill($attributes)->save();

        return $user->refresh();
    }

    public function assignRole(User $user, string $role): void
    {
        $user->assignRole($role);
    }
}
