<?php

declare(strict_types=1);

namespace Modules\Identity\Directory\Exceptions;

use RuntimeException;
use Throwable;

final class DirectoryUnreachable extends RuntimeException
{
    public static function from(Throwable $previous): self
    {
        return new self('The directory could not be reached.', 0, $previous);
    }

    public static function disabled(): self
    {
        return new self('The directory is disabled for this installation.');
    }
}
