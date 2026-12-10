<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Modules\TravelExpenseReport\Models\MasterSkRule;
use Modules\TravelExpenseReport\Repositories\MasterSkRuleRepository;

class MasterSkRuleService
{
    public function __construct(private MasterSkRuleRepository $repository) {}

    public function getAll(): Collection
    {
        return $this->repository->all();
    }

    public function findById(int $id): MasterSkRule
    {
        return $this->repository->findOrFail($id);
    }

    public function create(array $data): MasterSkRule
    {
        $this->assertUniqueKey($data['key']);

        return $this->repository->create($data);
    }

    public function update(int $id, array $data): MasterSkRule
    {
        $rule = $this->repository->findOrFail($id);
        $this->assertUniqueKey($data['key'], $id);
        $rule->update($data);

        return $rule;
    }

    public function delete(int $id): void
    {
        $this->repository->delete($id);
    }

    private function assertUniqueKey(string $key, ?int $ignoreId = null): void
    {
        if ($this->repository->keyExists($key, $ignoreId)) {
            throw ValidationException::withMessages(['key' => 'The rule key is already used.']);
        }
    }
}
