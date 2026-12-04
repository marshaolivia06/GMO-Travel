<?php

declare(strict_types=1);

namespace Modules\Identity\Directory;

final readonly class DirectoryUser
{
    public function __construct(
        public string $distinguishedName,
        public string $externalId,
        public string $username,
        public string $name,
        public ?string $email,
        public ?string $department,
        public ?string $title,
        public bool $isEnabled,
    ) {}
}
