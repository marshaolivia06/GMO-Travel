<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Modules\TravelExpenseReport\Models\MasterSkRule;

class MasterSkRuleService
{
    public function getAll(): Collection
    {
        return MasterSkRule::orderBy('key')->get();
    }

    public function findById(int $id): MasterSkRule
    {
        return MasterSkRule::findOrFail($id);
    }

    public function create(array $data): MasterSkRule
    {
        $this->assertUniqueKey($data['key']);

        return MasterSkRule::create($data);
    }

    public function update(int $id, array $data): MasterSkRule
    {
        $rule = MasterSkRule::findOrFail($id);
        $this->assertUniqueKey($data['key'], $id);
        $rule->update($data);

        return $rule;
    }

    public function delete(int $id): void
    {
        MasterSkRule::findOrFail($id)->delete();
    }

    private function assertUniqueKey(string $key, ?int $ignoreId = null): void
    {
        $exists = MasterSkRule::where('key', $key)
            ->when($ignoreId, fn ($query, $id) => $query->where('id', '!=', $id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['key' => 'The rule key is already used.']);
        }
    }
}
