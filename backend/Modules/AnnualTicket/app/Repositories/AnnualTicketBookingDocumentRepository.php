<?php

namespace Modules\AnnualTicket\Repositories;

use Modules\AnnualTicket\Models\AnnualTicketBookingDocument;

class AnnualTicketBookingDocumentRepository
{
    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): AnnualTicketBookingDocument
    {
        return AnnualTicketBookingDocument::create($attributes);
    }
}
