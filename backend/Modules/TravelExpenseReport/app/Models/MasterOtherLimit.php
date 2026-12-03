<?php

namespace Modules\TravelExpenseReport\Models;

use Illuminate\Database\Eloquent\Model;

class MasterOtherLimit extends Model
{
    protected $table = 'master_other_limits';

    protected $fillable = ['item_code', 'item_name', 'region_scope', 'currency', 'per_day', 'max_per_trip', 'basis', 'notes', 'effective_date', 'is_active'];

    protected $casts = ['per_day' => 'decimal:2', 'max_per_trip' => 'decimal:2', 'effective_date' => 'date', 'is_active' => 'boolean'];

    public static function resolve(string $itemCode, array $scopes): ?self
    {
        foreach ($scopes as $scope) {
            $limit = static::where('item_code', $itemCode)->where('region_scope', $scope)->where('is_active', true)->first();

            if ($limit) {
                return $limit;
            }
        }

        return null;
    }
}
