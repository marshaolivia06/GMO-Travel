<?php

namespace Modules\AnnualTicket\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Modules\UserManagement\Models\User;

/**
 * @property-read User|null $employee
 * @property-read AnnualTicketBooking|null $booking
 */
class AnnualTicket extends Model
{
    protected $fillable = [
        'employee_id',
        'quota_year',
        'route_condition',
        'ticket_arrangement',
        'status',
        'status_before_cancellation',
        'document_number',
        'request_type',
        'remarks',
        'evidence_path',
    ];

    // Supaya frontend langsung dapat URL lampiran evidence di JSON
    protected $appends = ['evidence_url'];

    public function getEvidenceUrlAttribute(): ?string
    {
        return $this->evidence_path ? Storage::disk('public')->url($this->evidence_path) : null;
    }

    /** @return BelongsTo<User, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    /** @return HasMany<AnnualTicketLeg, $this> */
    public function legs(): HasMany
    {
        return $this->hasMany(AnnualTicketLeg::class);
    }

    /** @return HasMany<AnnualTicketApproval, $this> */
    public function approvals(): HasMany
    {
        return $this->hasMany(AnnualTicketApproval::class)->orderBy('sequence');
    }

    /** @return HasMany<AnnualTicketFareReference, $this> */
    public function fareReferences(): HasMany
    {
        return $this->hasMany(AnnualTicketFareReference::class, 'request_id');
    }

    /** @return HasMany<AnnualTicketFareReferenceAttachment, $this> */
    public function fareReferenceAttachments(): HasMany
    {
        return $this->hasMany(AnnualTicketFareReferenceAttachment::class, 'request_id');
    }

    /** @return HasOne<AnnualTicketBooking, $this> */
    public function booking(): HasOne
    {
        return $this->hasOne(AnnualTicketBooking::class, 'request_id');
    }

    /** @return HasMany<AnnualTicketBookingDocument, $this> */
    public function bookingDocuments(): HasMany
    {
        return $this->hasMany(AnnualTicketBookingDocument::class, 'request_id');
    }

    /** @return HasMany<AnnualTicketLegCancellation, $this> */
    public function legCancellations(): HasMany
    {
        return $this->hasMany(AnnualTicketLegCancellation::class, 'request_id');
    }

    /** @return HasMany<AnnualTicketEmail, $this> */
    public function emails(): HasMany
    {
        return $this->hasMany(AnnualTicketEmail::class)->latest();
    }
}
