<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\TravelExpenseReport\Models\MasterSkRule;

class MasterSkRuleRepository
{
    /** @return Collection<int, MasterSkRule> */
    public function all(): Collection
    {
        return MasterSkRule::orderBy('key')->get();
    }

    public function findOrFail(int $id): MasterSkRule
    {
        return MasterSkRule::findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): MasterSkRule
    {
        return MasterSkRule::create($data);
    }

    public function delete(int $id): void
    {
        MasterSkRule::findOrFail($id)->delete();
    }

    /** @param array<string, mixed> $data */
    public function keyExists(string $key, ?int $ignoreId = null): bool
    {
        return MasterSkRule::where('key', $key)
            ->when($ignoreId, fn ($query, $id) => $query->where('id', '!=', $id))
            ->exists();
    }
}
