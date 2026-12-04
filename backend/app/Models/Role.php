<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\Blameable;
use App\Observers\BlameableObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property int|null $deleted_by
 */
#[ObservedBy(BlameableObserver::class)]
class Role extends SpatieRole
{
    use Blameable, SoftDeletes;
}
