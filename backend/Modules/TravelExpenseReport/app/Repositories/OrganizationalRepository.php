<?php

namespace Modules\TravelExpenseReport\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\AuthorityMatrix\Models\AuthorityMatrix;
use Modules\MasterManagement\Models\Section;
use Modules\UserManagement\Models\User;

class OrganizationalRepository
{
    /**
     * @param  array<int, int>  $roleIds
     */
    public function activeMatrixFor(array $roleIds, ?string $travelRegion): ?AuthorityMatrix
    {
        return AuthorityMatrix::with(['steps.role', 'steps.section', 'steps.department'])
            ->where('document_type', 'Travel Expense Report')
            ->where('status', 1)
            ->where(function ($query) use ($roleIds) {
                $query->whereNull('requester_role_id')->orWhereIn('requester_role_id', $roleIds);
            })
            // Business trip (Travel Order): matrix dibedakan per travel region -
            // kandidat = matrix region tsb + generic (tanpa region), yang spesifik region diprioritaskan
            ->where(function ($query) use ($travelRegion) {
                $query->whereNull('travel_region')->orWhere('travel_region', '');
                if ($travelRegion) {
                    $query->orWhere('travel_region', $travelRegion);
                }
            })
            // matrix spesifik region diprioritaskan - COALESCE agar baris NULL tidak
            // ikut mengganggu urutan (NULL = 'x' menghasilkan NULL yang diurutkan
            // paling depan saat DESC di PostgreSQL, tidak seperti MySQL)
            ->when($travelRegion, fn ($query) => $query->orderByRaw("(COALESCE(travel_region, '') = ?) DESC", [$travelRegion]))
            // matrix spesifik requester role diprioritaskan di atas matrix generik
            ->orderByRaw('requester_role_id IS NULL')
            ->first();
    }

    // Section tempat user menjadi pimpinan (sect head / supervisor)
    /** @return Collection<int, Section> */
    public function sectionsLedBy(int $userId): Collection
    {
        return Section::query()
            ->where('status', 1)
            ->where(fn ($query) => $query
                ->where('section_head_id', $userId)
                ->orWhere('supervisor_id', $userId))
            ->get();
    }

    /** @return Collection<int, User> */
    public function usersById($id): Collection
    {
        return User::query()->whereKey($id)->get();
    }

    /** @return Collection<int, User> */
    public function usersByRoleName(string $roleName): Collection
    {
        return User::role($roleName)->get();
    }
}
