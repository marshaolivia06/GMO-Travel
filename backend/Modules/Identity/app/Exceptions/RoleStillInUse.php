<?php

declare(strict_types=1);

namespace Modules\Identity\Exceptions;

use RuntimeException;

final class RoleStillInUse extends RuntimeException
{
    public static function heldBy(int $users): self
    {
        return new self(sprintf(
            '%d account(s) still hold this role. Move them to another role first, then delete it.',
            $users,
        ));
    }

    public static function lastAdminRole(): self
    {
        return new self('This is the only role that can manage roles. Deleting it would lock everyone out of administration.');
    }
}
