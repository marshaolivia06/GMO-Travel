<?php

namespace Modules\AnnualTicket\Repositories;

use Modules\AnnualTicket\Models\AnnualTicketLegCancellation;

class AnnualTicketLegCancellationRepository
{
    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): AnnualTicketLegCancellation
    {
        return AnnualTicketLegCancellation::create($attributes);
    }

    public function findByRequestAndLeg(int $requestId, int $legId): ?AnnualTicketLegCancellation
    {
        return AnnualTicketLegCancellation::where('request_id', $requestId)->where('leg_id', $legId)->first();
    }
}
