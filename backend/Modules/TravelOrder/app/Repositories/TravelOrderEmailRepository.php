<?php

declare(strict_types=1);

namespace Modules\TravelOrder\Repositories;

use Modules\TravelOrder\Models\TravelOrderEmail;

class TravelOrderEmailRepository
{
    /** @param array<string, mixed> $data */
    public function create(array $data): TravelOrderEmail
    {
        return TravelOrderEmail::create($data);
    }
}
