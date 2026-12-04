<?php

declare(strict_types=1);

namespace Modules\Identity\Services;

enum LoginCredential: string
{
    case Local = 'local';
    case Directory = 'directory';
}
