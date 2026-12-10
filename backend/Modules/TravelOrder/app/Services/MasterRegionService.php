<?php

declare(strict_types=1);

namespace Modules\TravelOrder\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\TravelOrder\Models\MasterRegion;
use Modules\TravelOrder\Repositories\MasterRateRepository;
use Modules\TravelOrder\Repositories\MasterRegionRepository;

class MasterRegionService
{
    public function __construct(
        private MasterRegionRepository $repository,
        private MasterRateRepository $rateRepository
    ) {}

    public function getAll(): Collection
    {
        return $this->repository->getAllWithDestinations();
    }

    public function findById(int $id): MasterRegion
    {
        return $this->repository->findOrFailWithDestinations($id);
    }

    public function create(array $data): MasterRegion
    {
        return DB::transaction(function () use ($data) {
            $destinations = $data['destinations'] ?? [];
            unset($data['destinations']);

            $region = $this->repository->create($data);
            $this->syncDestinations($region, $destinations);

            return $region->load('destinations');
        });
    }

    public function update(int $id, array $data): MasterRegion
    {
        return DB::transaction(function () use ($id, $data) {
            $region = $this->repository->findOrFail($id);
            $hasDestinations = array_key_exists('destinations', $data);
            $destinations = $data['destinations'] ?? [];
            unset($data['destinations']);

            $region->update($data);

            if ($hasDestinations) {
                $this->syncDestinations($region, $destinations);
            }

            return $region->load('destinations');
        });
    }

    public function hasRates(int $id): bool
    {
        return $this->rateRepository->existsForRegion($id);
    }

    public function delete(int $id): void
    {
        $this->repository->deleteById($id);
    }

    private function syncDestinations(MasterRegion $region, array $names): void
    {
        $region->destinations()->whereNotIn('name', $names)->delete();

        foreach ($names as $name) {
            $region->destinations()->firstOrCreate(['name' => $name]);
        }
    }
}
