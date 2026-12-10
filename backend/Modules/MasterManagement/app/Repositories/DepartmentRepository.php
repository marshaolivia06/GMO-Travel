<?php

namespace Modules\MasterManagement\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\MasterManagement\Models\Category;
use Modules\MasterManagement\Models\Department;
use Modules\MasterManagement\Models\MasterDivision;
use Modules\UserManagement\Models\User;

class DepartmentRepository
{
    public function findByHead(int $userId): ?Department
    {
        return Department::where('dept_head_id', $userId)->first();
    }

    public function findByAdmin(int $userId): ?Department
    {
        return Department::where('dept_admin_id', $userId)->first();
    }

    public function findActiveById(int $id): ?Department
    {
        return Department::where('id', $id)->where('status', 1)->first();
    }

    public function findActiveByHead(int $userId): ?Department
    {
        return Department::query()
            ->where('status', 1)
            ->where('dept_head_id', $userId)
            ->first();
    }

    public function findActiveByHeadOrAdmin(int $userId): ?Department
    {
        return Department::where('status', 1)
            ->where(fn ($query) => $query
                ->where('dept_head_id', $userId)
                ->orWhere('dept_admin_id', $userId))
            ->first();
    }

    public function activeIdByHead(int $userId): ?int
    {
        return Department::query()
            ->where('status', 1)
            ->where('dept_head_id', $userId)
            ->value('id');
    }

    public function isHeadOf(int $departmentId, int $userId): bool
    {
        return Department::where('id', $departmentId)
            ->where('dept_head_id', $userId)
            ->exists();
    }

    public function headIdById(int $departmentId): ?int
    {
        return Department::where('id', $departmentId)->value('dept_head_id');
    }

    public function divisionHeadIdById(int $departmentId): ?int
    {
        return Department::where('id', $departmentId)->value('division_head_id');
    }

    /** @param array<int, int> $userIds @return Collection<int, Department> */
    public function findActiveByHeads(array $userIds): Collection
    {
        return Department::whereIn('dept_head_id', $userIds)->get();
    }

    /** @param array<int, int> $userIds @return Collection<int, Department> */
    public function findActiveByHeadsIndexed(array $userIds): Collection
    {
        return Department::query()
            ->where('status', 1)
            ->whereIn('dept_head_id', $userIds)
            ->get()
            ->keyBy('dept_head_id');
    }

    /** @return Collection<int, Department> */
    public function getAll(): Collection
    {
        return Department::with([
            'category',
            'deptHead',
            'deptAdmin',
            'divisionHead',
        ])
            ->where('status', 1)
            ->latest()
            ->get();
    }

    public function findById(int $id): Department
    {
        return Department::with([
            'category',
            'deptHead',
            'deptAdmin',
            'divisionHead',
        ])
            ->where('status', 1)
            ->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Department
    {
        return Department::create($data)
            ->load([
                'category',
                'deptHead',
                'deptAdmin',
                'divisionHead',
            ]);
    }

    /** @param array<string, mixed> $data */
    public function update(
        Department $department,
        array $data
    ): Department {
        $department->update($data);

        return $department->fresh()->load([
            'category',
            'deptHead',
            'deptAdmin',
            'divisionHead',
        ]);
    }

    public function delete(Department $department): bool
    {
        return $department->update([
            'status' => 0,
        ]);
    }

    /** @return array{categories: Collection<int, Category>, dept_heads: Collection<int, User>, dept_admins: Collection<int, User>, division_heads: Collection<int, MasterDivision>} */
    public function getOptions(): array
    {
        return [
            'categories' => Category::where('status', 1)
                ->select(
                    'id',
                    'name'
                )
                ->get(),

            'dept_heads' => User::where('status', 1)
                ->role('Dept Head')
                ->select(
                    'id',
                    'name'
                )
                ->get(),

            'dept_admins' => User::where('status', 1)
                ->role('Dept Admin')
                ->select(
                    'id',
                    'name'
                )
                ->get(),

            'division_heads' => MasterDivision::select(
                'id',
                'division_name'
            )->get(),
        ];
    }
}
