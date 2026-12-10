<?php

namespace App\Models;

use App\Concerns\Blameable;
use App\Enums\AccountStatus;
use App\Enums\AuthSource;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property string $email
 * @property AuthSource $auth_source
 * @property bool $is_active
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Blameable, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'email_verified_at',
        'auth_source',
        'external_id',
        'directory_department',
        'title',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime:Y-m-d H:i:s',
            'created_at' => 'datetime:Y-m-d H:i:s',
            'updated_at' => 'datetime:Y-m-d H:i:s',
            'password' => 'hashed',
            'auth_source' => AuthSource::class,
            'is_active' => 'boolean',
        ];
    }

    public function isDirectoryBacked(): bool
    {
        return $this->auth_source->isDirectoryBacked();
    }

    public function status(): AccountStatus
    {
        return $this->is_active ? AccountStatus::Active : AccountStatus::Deactivated;
    }

    public function getDefaultGuardName(): string
    {
        return 'web';
    }

    public function guardName(): string
    {
        return 'web';
    }
}
