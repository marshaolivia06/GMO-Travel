<?php

declare(strict_types=1);

namespace Modules\Identity\Exceptions;

use App\Enums\AccountStatus;
use RuntimeException;

final class AccountNotUsable extends RuntimeException
{
    private function __construct(public readonly AccountStatus $status)
    {
        parent::__construct($status->message());
    }

    public static function because(AccountStatus $status): self
    {
        return new self($status);
    }
}
