<?php

declare(strict_types=1);

namespace Modules\UserManagement\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Modules\MasterManagement\Models\MasterEmployee;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property bool $status
 * @property-read MasterEmployee|null $employee
 * @property-read string|null $point_of_hire
 * @property-read string|null $hire_region
 * @property-read string|null $office_location
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    use HasRoles {
        roles as spatieRoles;
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
    ];

    protected $appends = [
        'point_of_hire',
        'hire_region',
        'office_location',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // User dinonaktifkan -> cabut semua token agar sesi yang sedang aktif langsung putus
        static::updated(function (User $user) {
            if ($user->wasChanged('status') && ! $user->status) {
                $user->tokens()->delete();
            }
        });
    }

    public function getDefaultGuardName(): string
    {
        return 'web';
    }

    /** @return HasOne<MasterEmployee, $this> */
    public function employee(): HasOne
    {
        return $this->hasOne(MasterEmployee::class);
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->spatieRoles();
    }

    // Point of Hire & wilayah entitlement tersimpan di master_employees (relasi employee)
    // - hire_region: null = Domestic, selain itu singapore / overseas
    public function getPointOfHireAttribute(): ?string
    {
        return $this->employee?->point_of_hire;
    }

    public function getHireRegionAttribute(): ?string
    {
        return $this->employee?->hire_region;
    }

    public function getOfficeLocationAttribute(): ?string
    {
        return $this->employee?->office_location;
    }
}
