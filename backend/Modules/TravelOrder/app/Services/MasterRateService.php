<?php

declare(strict_types=1);

namespace Modules\TravelOrder\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Modules\TravelOrder\Models\MasterRate;
use Modules\TravelOrder\Repositories\MasterRateRepository;

class MasterRateService
{
    public function __construct(private MasterRateRepository $repository) {}

    public function getAll(?int $regionId = null): Collection
    {
        return $this->repository->getAllWithRegion($regionId);
    }

    public function findById(int $id): MasterRate
    {
        return $this->repository->findOrFailWithRegion($id);
    }

    public function create(array $data): MasterRate
    {
        $data = $this->normalize($data);
        $this->assertNoOverlap($data);

        return $this->repository->create($data)->load('region');
    }

    public function update(int $id, array $data): MasterRate
    {
        $rate = $this->repository->findOrFail($id);
        $data = $this->normalize($data);
        $this->assertNoOverlap($data, $id);
        $rate->update($data);

        return $rate->load('region');
    }

    public function delete(int $id): void
    {
        $this->repository->deleteById($id);
    }

    private function normalize(array $data): array
    {
        if ($data['meal_basis'] === 'at_cost') {
            $data['meal_limit_per_meal'] = null;
        }

        if (($data['daily_allowance'] ?? null) === null) {
            $data['daily_allowance'] = null;
            $data['daily_allowance_max_days'] = null;
        }

        return $data;
    }

    private function assertNoOverlap(array $data, ?int $ignoreId = null): void
    {
        if ($this->repository->hasOverlappingRate($data, $ignoreId)) {
            throw ValidationException::withMessages(['grade_min' => 'The grade range overlaps another rate in the same region and effective period.']);
        }
    }
}
