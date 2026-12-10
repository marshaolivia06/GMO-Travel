<?php

namespace Modules\AnnualTicket\Repositories;

use Modules\AnnualTicket\Models\AnnualTicketEmail;

class AnnualTicketEmailRepository
{
    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): AnnualTicketEmail
    {
        return AnnualTicketEmail::create($attributes);
    }
}
