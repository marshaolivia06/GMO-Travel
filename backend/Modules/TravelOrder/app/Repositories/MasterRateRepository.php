<?php

declare(strict_types=1);

namespace Modules\TravelOrder\Repositories;

use Illuminate\Support\Collection;
use Modules\TravelOrder\Models\MasterNoDailyAllowanceDestination;
use Modules\TravelOrder\Models\MasterRate;
use Modules\TravelOrder\Models\MasterRegion;

class MasterRateRepository
{
    public function getRegions(): Collection
    {
        return MasterRegion::query()->orderBy('id')->get(['id', 'code', 'name', 'currency', 'travel_area_label']);
    }

    public function getAllWithRegion(?int $regionId = null): Collection
    {
        return MasterRate::with('region')
            ->when($regionId, fn ($query, $id) => $query->where('region_id', $id))
            ->orderBy('region_id')
            ->orderBy('grade_min')
            ->orderByDesc('effective_from')
            ->get();
    }

    public function findOrFailWithRegion(int $id): MasterRate
    {
        return MasterRate::with('region')->findOrFail($id);
    }

    public function findRegion(int $regionId): ?MasterRegion
    {
        return MasterRegion::find($regionId);
    }

    public function findActiveRate(int $regionId, int $grade, string $date): ?MasterRate
    {
        return MasterRate::query()->where('region_id', $regionId)->where('grade_min', '<=', $grade)->where('grade_max', '>=', $grade)->whereDate('effective_from', '<=', $date)->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date))->orderByDesc('effective_from')->first();
    }

    public function isNoDailyAllowanceDestination(int $regionId, ?string $destination): bool
    {
        if (blank($destination)) {
            return false;
        }

        return MasterNoDailyAllowanceDestination::query()->where('region_id', $regionId)->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($destination))])->exists();
    }

    public function findOrFail(int $id): MasterRate
    {
        return MasterRate::findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): MasterRate
    {
        return MasterRate::create($data);
    }

    public function deleteById(int $id): bool
    {
        return (bool) MasterRate::findOrFail($id)->delete();
    }

    public function existsForRegion(int $regionId): bool
    {
        return MasterRate::where('region_id', $regionId)->exists();
    }

    /** @param array<string, mixed> $data */
    public function hasOverlappingRate(array $data, ?int $ignoreId = null): bool
    {
        return MasterRate::where('region_id', $data['region_id'])
            ->when($ignoreId, fn ($query, $id) => $query->where('id', '!=', $id))
            ->where('grade_min', '<=', $data['grade_max'])
            ->where('grade_max', '>=', $data['grade_min'])
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $data['effective_from']))
            ->when($data['effective_to'] ?? null, fn ($query, $to) => $query->where('effective_from', '<=', $to))
            ->exists();
    }
}
