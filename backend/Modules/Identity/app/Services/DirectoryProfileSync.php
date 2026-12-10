<?php

declare(strict_types=1);

namespace Modules\Identity\Services;

use App\Enums\AuthSource;
use App\Enums\RoleName;
use App\Models\User;
use Modules\Identity\Directory\DirectoryUser;
use Modules\Identity\Repositories\UserRepositoryInterface;

final class DirectoryProfileSync
{
    public function __construct(private readonly UserRepositoryInterface $users) {}

    public function apply(User $user, DirectoryUser $entry): User
    {
        return $this->users->update($user, $this->attributesFrom($entry));
    }

    public function enrol(DirectoryUser $entry): User
    {
        $user = $this->users->create([
            ...$this->attributesFrom($entry),
            'auth_source' => AuthSource::Ldap,
            'is_active' => true,
        ]);

        $this->users->assignRole($user, RoleName::Member->value);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributesFrom(DirectoryUser $entry): array
    {
        return [
            'name' => $entry->name,
            'username' => mb_strtolower($entry->username),
            'email' => mb_strtolower((string) ($entry->email ?? $entry->username)),
            'external_id' => $entry->externalId,
            'title' => $entry->title,
            'directory_department' => $entry->department,
        ];
    }
}
