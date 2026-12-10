<?php

namespace Modules\MasterManagement\Repositories;

use Modules\MasterManagement\Models\MasterDivision;

class MasterDivisionRepository
{
    public function find(int $id): ?MasterDivision
    {
        return MasterDivision::find($id);
    }

    public function findOrFail(int $id): MasterDivision
    {
        return MasterDivision::findOrFail($id);
    }

    public function findHeadDivision(int $userId): ?MasterDivision
    {
        return MasterDivision::where('division_head_id', $userId)->first();
    }

    public function divisionNameByHead(int $userId): ?string
    {
        return MasterDivision::where('division_head_id', $userId)->value('division_name');
    }

    public function headIdById(int $id): ?int
    {
        return MasterDivision::where('id', $id)->value('division_head_id');
    }

    public function isHeadOf(int $divisionId, int $userId): bool
    {
        return MasterDivision::where('id', $divisionId)
            ->where('division_head_id', $userId)
            ->exists();
    }
}
