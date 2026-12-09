<?php

declare(strict_types=1);

namespace Modules\UserManagement\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Modules\MasterManagement\Models\MasterEmployee;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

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

    public function employee(): HasOne
    {
        return $this->hasOne(MasterEmployee::class);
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
