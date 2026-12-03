<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\Blameable;
use App\Enums\AccountStatus;
use App\Enums\AuthSource;
use App\Observers\BlameableObserver;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string $username
 * @property AuthSource $auth_source
 * @property string|null $external_id
 * @property string|null $directory_department
 * @property string|null $title
 * @property bool $is_active
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $deleted_by
 */
#[ObservedBy(BlameableObserver::class)]
#[Fillable(['name', 'username', 'email', 'password', 'auth_source', 'external_id', 'directory_department', 'title', 'is_active'])]
#[Hidden(['password', 'remember_token', 'external_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Blameable, HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    public function isDirectoryBacked(): bool
    {
        return $this->auth_source->isDirectoryBacked();
    }

    public function status(): AccountStatus
    {
        return $this->is_active ? AccountStatus::Active : AccountStatus::Deactivated;
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'auth_source' => AuthSource::class,
            'is_active' => 'boolean',
        ];
    }
}
