<?php

namespace Modules\AnnualTicket\Repositories;

use Modules\AnnualTicket\Models\AnnualTicketFareReference;

class AnnualTicketFareReferenceRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $values
     */
    public function updateOrCreate(array $attributes, array $values): AnnualTicketFareReference
    {
        return AnnualTicketFareReference::updateOrCreate($attributes, $values);
    }
}
