<?php

declare(strict_types=1);

namespace Modules\TravelOrder\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\TravelOrder\Models\MasterRegion;

class MasterRegionRepository
{
    public function find(int $id): ?MasterRegion
    {
        return MasterRegion::find($id);
    }

    public function findOrFail(int $id): MasterRegion
    {
        return MasterRegion::findOrFail($id);
    }

    /** @return Collection<int, MasterRegion> */
    public function getAllWithDestinations(): Collection
    {
        return MasterRegion::with('destinations')->orderBy('id')->get();
    }

    public function findOrFailWithDestinations(int $id): MasterRegion
    {
        return MasterRegion::with('destinations')->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): MasterRegion
    {
        return MasterRegion::create($data);
    }

    public function deleteById(int $id): bool
    {
        return (bool) MasterRegion::findOrFail($id)->delete();
    }
}
