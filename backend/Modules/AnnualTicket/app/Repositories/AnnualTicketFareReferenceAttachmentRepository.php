<?php

namespace Modules\AnnualTicket\Repositories;

use Modules\AnnualTicket\Models\AnnualTicketFareReferenceAttachment;

class AnnualTicketFareReferenceAttachmentRepository
{
    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): AnnualTicketFareReferenceAttachment
    {
        return AnnualTicketFareReferenceAttachment::create($attributes);
    }
}
