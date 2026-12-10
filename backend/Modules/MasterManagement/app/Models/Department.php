<?php

namespace Modules\MasterManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\UserManagement\Models\User;

class Department extends Model
{
    protected $table = 'departments';

    protected $fillable = [
        'name',
        'category_id',
        'dept_head_id',
        'dept_admin_id',
        'division_head_id',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<User, $this> */
    public function deptHead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dept_head_id');
    }

    /** @return BelongsTo<User, $this> */
    public function deptAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dept_admin_id');
    }

    /** @return BelongsTo<MasterDivision, $this> */
    public function divisionHead(): BelongsTo
    {
        return $this->belongsTo(MasterDivision::class, 'division_head_id');
    }
}
