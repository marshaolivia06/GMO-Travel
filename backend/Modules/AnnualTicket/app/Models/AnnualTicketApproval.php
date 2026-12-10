<?php

namespace Modules\AnnualTicket\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\AuthorityMatrix\Models\AuthorityMatrixStep;
use Modules\UserManagement\Models\User;
use Spatie\Permission\Models\Role;

/**
 * @property-read AuthorityMatrixStep|null $matrixStep
 * @property-read Role $role
 * @property-read User|null $user
 */
class AnnualTicketApproval extends Model
{
    protected $fillable = [
        'annual_ticket_id',
        'sequence',
        'authority_matrix_step_id',
        'action_type',
        'flow_type',
        'role_id',
        'user_id',
        'status',
        'note',
        'acted_at',
    ];

    protected $casts = [
        'acted_at' => 'datetime',
    ];

    // Supaya frontend langsung dapat nama actor dan nama role di JSON
    // (action_type tidak perlu di-append karena sudah kolom asli tabel)
    protected $appends = ['name', 'role_name'];

    /** @return BelongsTo<AnnualTicket, $this> */
    public function annualTicket(): BelongsTo
    {
        return $this->belongsTo(AnnualTicket::class);
    }

    /** @return BelongsTo<AuthorityMatrixStep, $this> */
    public function matrixStep(): BelongsTo
    {
        return $this->belongsTo(AuthorityMatrixStep::class, 'authority_matrix_step_id');
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getNameAttribute(): ?string
    {
        return $this->user?->name;
    }

    public function getRoleNameAttribute(): ?string
    {
        return $this->role->name;
    }

    public function getActionTypeAttribute(): ?string
    {
        return $this->attributes['action_type'] ?? $this->matrixStep?->action_type;
    }
}
