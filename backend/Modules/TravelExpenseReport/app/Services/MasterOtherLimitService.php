<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Modules\TravelExpenseReport\Models\MasterOtherLimit;

class MasterOtherLimitService
{
    public function getAll(?string $itemCode = null): Collection
    {
        return MasterOtherLimit::query()
            ->when($itemCode, fn ($query, $code) => $query->where('item_code', $code))
            ->orderBy('item_code')
            ->orderBy('region_scope')
            ->get();
    }

    public function findById(int $id): MasterOtherLimit
    {
        return MasterOtherLimit::findOrFail($id);
    }

    public function create(array $data): MasterOtherLimit
    {
        $this->assertUniqueScope($data['item_code'], $data['region_scope']);

        return MasterOtherLimit::create($data);
    }

    public function update(int $id, array $data): MasterOtherLimit
    {
        $limit = MasterOtherLimit::findOrFail($id);
        $this->assertUniqueScope($data['item_code'], $data['region_scope'], $id);
        $limit->update($data);

        return $limit;
    }

    public function delete(int $id): void
    {
        MasterOtherLimit::findOrFail($id)->delete();
    }

    private function assertUniqueScope(string $itemCode, string $regionScope, ?int $ignoreId = null): void
    {
        $exists = MasterOtherLimit::where('item_code', $itemCode)
            ->where('region_scope', $regionScope)
            ->when($ignoreId, fn ($query, $id) => $query->where('id', '!=', $id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['region_scope' => 'This item already has a limit for the selected region scope.']);
        }
    }
}
