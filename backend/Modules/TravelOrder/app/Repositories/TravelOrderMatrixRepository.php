<?php

namespace Modules\TravelOrder\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\AuthorityMatrix\Models\AuthorityMatrix;
use Modules\UserManagement\Models\User;

class TravelOrderMatrixRepository
{
    /** @param iterable<int, int> $roleIds */
    public function findActiveMatrixForTravelRegion(?string $travelRegion, iterable $roleIds): ?AuthorityMatrix
    {
        return AuthorityMatrix::with('steps.role')
            ->where('document_type', 'Travel Order')
            ->where('status', 1)
            ->where('travel_region', $travelRegion)
            ->whereIn('requester_role_id', $roleIds)
            ->first();
    }

    /** @return Collection<int, User> */
    public function usersByRoleName(string $roleName): Collection
    {
        return User::role($roleName)->get();
    }
}
