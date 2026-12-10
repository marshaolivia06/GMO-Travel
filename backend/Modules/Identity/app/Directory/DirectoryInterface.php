<?php

declare(strict_types=1);

namespace Modules\Identity\Directory;

use Modules\Identity\Directory\Exceptions\DirectoryUnreachable;

interface DirectoryInterface
{
    public function isEnabled(): bool;

    /**
     * @throws DirectoryUnreachable
     */
    public function findByIdentifier(string $identifier): ?DirectoryUser;

    /**
     * @throws DirectoryUnreachable
     */
    public function attempt(DirectoryUser $user, string $password): bool;
}
