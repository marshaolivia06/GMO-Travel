<?php

namespace Modules\AnnualTicket\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AnnualTicketLeg extends Model
{
    protected $fillable = [
        'annual_ticket_id',
        'traveler_type',
        'traveler_id',
        'name',
        'relationship',
        'direction',
        'travel_date',
        'reschedule_date',
        'travel_from',
        'travel_to',
    ];

    protected $casts = [
        'travel_date' => 'date',
        'reschedule_date' => 'date',
    ];

    /** @return BelongsTo<AnnualTicket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(AnnualTicket::class, 'annual_ticket_id');
    }

    /** @return HasOne<AnnualTicketLegCancellation, $this> */
    public function cancellation(): HasOne
    {
        return $this->hasOne(AnnualTicketLegCancellation::class, 'leg_id');
    }
}
