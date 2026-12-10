<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Doubles;

use Modules\Identity\Directory\DirectoryInterface;
use Modules\Identity\Directory\DirectoryUser;

final class FakeDirectory implements DirectoryInterface
{
    /**
     * @var array<string, array{user: DirectoryUser, password: string}>
     */
    private array $entries = [];

    public function add(DirectoryUser $user, string $password): void
    {
        $this->entries[mb_strtolower($user->username)] = ['user' => $user, 'password' => $password];
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function findByIdentifier(string $identifier): ?DirectoryUser
    {
        $local = mb_strtolower(explode('@', trim($identifier))[0]);

        return ($this->entries[$local] ?? null)['user'] ?? null;
    }

    public function attempt(DirectoryUser $user, string $password): bool
    {
        return ($this->entries[mb_strtolower($user->username)]['password'] ?? null) === $password;
    }

    public static function person(string $username, bool $enabled = true): DirectoryUser
    {
        return new DirectoryUser(
            distinguishedName: 'CN='.$username.',OU=Users,DC=example,DC=com',
            externalId: md5($username),
            username: $username,
            name: ucfirst($username).' Example',
            email: $username.'@example.com',
            department: 'Example Department',
            title: 'Engineer',
            isEnabled: $enabled,
        );
    }
}
