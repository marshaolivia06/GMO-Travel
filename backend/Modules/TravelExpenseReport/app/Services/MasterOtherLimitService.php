<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Modules\TravelExpenseReport\Models\MasterOtherLimit;
use Modules\TravelExpenseReport\Repositories\MasterOtherLimitRepository;

class MasterOtherLimitService
{
    public function __construct(private MasterOtherLimitRepository $repository) {}

    public function getAll(?string $itemCode = null): Collection
    {
        return $this->repository->all($itemCode);
    }

    public function findById(int $id): MasterOtherLimit
    {
        return $this->repository->findOrFail($id);
    }

    public function create(array $data): MasterOtherLimit
    {
        $this->assertUniqueScope($data['item_code'], $data['region_scope']);

        return $this->repository->create($data);
    }

    public function update(int $id, array $data): MasterOtherLimit
    {
        $limit = $this->repository->findOrFail($id);
        $this->assertUniqueScope($data['item_code'], $data['region_scope'], $id);
        $limit->update($data);

        return $limit;
    }

    public function delete(int $id): void
    {
        $this->repository->delete($id);
    }

    private function assertUniqueScope(string $itemCode, string $regionScope, ?int $ignoreId = null): void
    {
        if ($this->repository->scopeExists($itemCode, $regionScope, $ignoreId)) {
            throw ValidationException::withMessages(['region_scope' => 'This item already has a limit for the selected region scope.']);
        }
    }
}
