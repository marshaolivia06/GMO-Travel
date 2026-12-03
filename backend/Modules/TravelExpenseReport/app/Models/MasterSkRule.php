<?php

namespace Modules\TravelExpenseReport\Models;

use Illuminate\Database\Eloquent\Model;

class MasterSkRule extends Model
{
    protected $table = 'master_sk_rules';

    protected $fillable = ['key', 'name', 'value', 'unit', 'description', 'is_active'];

    protected $casts = ['value' => 'decimal:2', 'is_active' => 'boolean'];

    public static function valueOf(string $key): ?float
    {
        $rule = static::where('key', $key)->where('is_active', true)->first();

        return $rule ? (float) $rule->value : null;
    }
}
