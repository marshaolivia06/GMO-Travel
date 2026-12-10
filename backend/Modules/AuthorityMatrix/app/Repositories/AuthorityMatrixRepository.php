<?php

namespace Modules\AuthorityMatrix\Repositories;

use Illuminate\Support\Collection;
use Modules\AuthorityMatrix\Models\AuthorityMatrix;
use Modules\AuthorityMatrix\Models\AuthorityMatrixStep;
use Modules\MasterManagement\Models\Section;
use Modules\UserManagement\Models\User;

class AuthorityMatrixRepository
{
    private const RELATIONS = [
        'requesterRole',
        'steps.role',
        'steps.section',
        'steps.supervisor',
        'steps.department',
    ];

    public function all()
    {
        return AuthorityMatrix::with(self::RELATIONS)
            ->where('status', 1)
            ->get();
    }

    public function find($id)
    {
        return AuthorityMatrix::with(self::RELATIONS)
            ->where('status', 1)
            ->findOrFail($id);
    }

    public function create(array $data)
    {
        return AuthorityMatrix::create($data);
    }

    public function update(AuthorityMatrix $matrix, array $data)
    {
        $matrix->update($data);

        return $matrix;
    }

    // soft delete manual: status 0 = dianggap terhapus di UI
    public function delete(AuthorityMatrix $matrix)
    {
        return $matrix->update(['status' => 0]);
    }

    /**
     * @param  Collection<int, int>  $roleIds
     */
    public function findActiveForDocumentTypeAndRequesterRoles(string $documentType, Collection $roleIds): ?AuthorityMatrix
    {
        return AuthorityMatrix::with('steps.role')
            ->where('document_type', $documentType)
            ->where('status', 1)
            ->where(function ($query) use ($roleIds) {
                $query->whereNull('requester_role_id')->orWhereIn('requester_role_id', $roleIds);
            })
            // matrix spesifik requester role diprioritaskan di atas matrix generik
            ->orderByRaw('requester_role_id IS NULL')
            ->first();
    }

    /** @return Collection<int, User> */
    public function usersBySectionColumn(?string $area, ?int $departmentId, string $column): Collection
    {
        return User::whereIn('id', Section::query()
            ->when($area, fn ($query) => $query->where('area', $area))
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->whereNotNull($column)
            ->select($column))
            ->get();
    }

    /** @return Collection<int, User> */
    public function usersByRoleName(string $roleName): Collection
    {
        return User::role($roleName)->get();
    }

    /** @return Collection<int, Section> */
    public function sectionsWhereHeadOrSupervisor(int $userId): Collection
    {
        return Section::where(fn ($query) => $query
            ->where('section_head_id', $userId)
            ->orWhere('supervisor_id', $userId))
            ->get();
    }

    /** @return Collection<int, AuthorityMatrixStep> */
    public function allStepsWithRole(): Collection
    {
        return AuthorityMatrixStep::with('role')->get();
    }

    /**
     * @param  Collection<int, int>  $roleIds
     * @return array<int, int>
     */
    public function unconstrainedRoleIds(Collection $roleIds): array
    {
        return AuthorityMatrixStep::query()
            ->whereIn('role_id', $roleIds)
            ->whereNull('section_id')
            ->whereNull('department_id')
            ->whereNull('division_id')
            ->whereNull('area')
            ->where(fn ($query) => $query->where('is_specific_supervisor', false)->orWhereNull('supervisor_id'))
            ->pluck('role_id')
            ->unique()
            ->values()
            ->all();
    }
}
