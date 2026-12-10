<?php

namespace Modules\MasterManagement\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\MasterManagement\Models\Department;
use Modules\MasterManagement\Models\Section;
use Modules\UserManagement\Models\User;

class SectionRepository
{
    public function sectionNameByHead(int $userId): ?string
    {
        return Section::where('section_head_id', $userId)->value('name');
    }

    public function valueById(int $id, string $column): mixed
    {
        return Section::where('id', $id)->value($column);
    }

    public function findHeadSection(int $userId): ?Section
    {
        return Section::where('section_head_id', $userId)->first();
    }

    public function findHeadSectionWithDepartment(int $userId): ?Section
    {
        return Section::with('department')
            ->where('section_head_id', $userId)
            ->first();
    }

    public function findActiveHeadSectionWithDepartment(int $userId): ?Section
    {
        return Section::query()
            ->with('department')
            ->where('section_head_id', $userId)
            ->where('status', 1)
            ->whereHas('department', fn ($query) => $query->where('status', 1))
            ->first();
    }

    /** @param array<int, int> $userIds @return Collection<int, Section> */
    public function findActiveHeadSectionsWithDepartment(array $userIds): Collection
    {
        return Section::query()
            ->with('department')
            ->where('status', 1)
            ->whereIn('section_head_id', $userIds)
            ->whereHas('department', fn ($query) => $query->where('status', 1))
            ->get();
    }

    /** @param array<int, int> $userIds @return Collection<int, Section> */
    public function activeHeadSectionsWithDepartmentIndexed(array $userIds): Collection
    {
        return Section::query()
            ->with('department:id,name')
            ->where('status', 1)
            ->whereIn('section_head_id', $userIds)
            ->get()
            ->keyBy('section_head_id');
    }

    /** @return Collection<int, Section> */
    public function findActiveByDepartmentId(int $departmentId): Collection
    {
        return Section::query()
            ->where('status', 1)
            ->where('department_id', $departmentId)
            ->get();
    }

    /** @return Collection<int, Section> */
    public function getAll(): Collection
    {
        return Section::with([
            'sectionHead',
            'supervisor',
            'department',
            'staff.user',
        ])
            ->where('status', 1)
            ->latest()
            ->get();
    }

    public function findById(int $id): Section
    {
        return Section::with([
            'sectionHead',
            'supervisor',
            'department',
            'staff.user',
        ])
            ->where('status', 1)
            ->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Section
    {
        $staffIds = $data['staff_ids'] ?? [];
        unset($data['staff_ids']);

        $section = DB::transaction(function () use ($data, $staffIds) {
            $section = Section::create($data);
            $this->syncStaff($section, $staffIds);

            return $section;
        });

        return $section->fresh()->load([
            'sectionHead',
            'supervisor',
            'department',
            'staff.user',
        ]);
    }

    /** @param array<string, mixed> $data */
    public function update(
        Section $section,
        array $data
    ): Section {
        $staffIds = $data['staff_ids'] ?? [];
        unset($data['staff_ids']);

        DB::transaction(function () use ($section, $data, $staffIds) {
            $section->update($data);
            $this->syncStaff($section, $staffIds);
        });

        return $section->fresh()->load([
            'sectionHead',
            'supervisor',
            'department',
            'staff.user',
        ]);
    }

    // Sinkronisasi staff section - user yang dihapus dari daftar dikeluarkan dari pivot
    /** @param array<int, int> $staffIds */
    private function syncStaff(Section $section, array $staffIds): void
    {
        $current = $section->staff()->pluck('user_id')->all();

        $toAdd = array_diff($staffIds, $current);
        $toRemove = array_diff($current, $staffIds);

        foreach ($toAdd as $userId) {
            $section->staff()->firstOrCreate(['user_id' => $userId]);
        }

        if ($toRemove) {
            $section->staff()->whereIn('user_id', $toRemove)->delete();
        }
    }

    public function delete(Section $section): bool
    {
        return $section->update([
            'status' => 0,
        ]);
    }

    /** @return array{section_heads: Collection<int, User>, supervisors: Collection<int, User>, staffs: Collection<int, User>, departments: Collection<int, Department>} */
    public function getOptions(): array
    {
        return [
            'section_heads' => User::where('status', 1)
                ->role('Sect Head')
                ->select(
                    'id',
                    'name'
                )
                ->get(),

            'supervisors' => User::where('status', 1)
                ->role('Supervisor')
                ->select(
                    'id',
                    'name'
                )
                ->get(),

            'staffs' => User::where('status', 1)
                ->role('Staff')
                ->select(
                    'id',
                    'name'
                )
                ->get(),

            'departments' => Department::where('status', 1)
                ->select(
                    'id',
                    'name'
                )
                ->get(),
        ];
    }
}
