<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\TravelExpenseReport\Models\MasterOtherLimit;

class MasterOtherLimitRepository
{
    /** @return Collection<int, MasterOtherLimit> */
    public function all(?string $itemCode = null): Collection
    {
        return MasterOtherLimit::query()
            ->when($itemCode, fn ($query, $code) => $query->where('item_code', $code))
            ->orderBy('item_code')
            ->orderBy('region_scope')
            ->get();
    }

    public function findOrFail(int $id): MasterOtherLimit
    {
        return MasterOtherLimit::findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): MasterOtherLimit
    {
        return MasterOtherLimit::create($data);
    }

    public function delete(int $id): void
    {
        MasterOtherLimit::findOrFail($id)->delete();
    }

    public function scopeExists(string $itemCode, string $regionScope, ?int $ignoreId = null): bool
    {
        return MasterOtherLimit::where('item_code', $itemCode)
            ->where('region_scope', $regionScope)
            ->when($ignoreId, fn ($query, $id) => $query->where('id', '!=', $id))
            ->exists();
    }
}
