<?php

namespace Modules\TravelOrder\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\TravelOrder\Enums\ActivityCategory;
use Modules\TravelOrder\Models\TravelOrderGroup;
use Modules\TravelOrder\Repositories\MasterRegionRepository;
use Modules\TravelOrder\Repositories\TravelOrderGroupRepository;

class TravelOrderGroupService
{
    public function __construct(protected TravelOrderGroupRepository $repository, protected MasterRegionRepository $masterRegionRepository) {}

    public function list(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->repository->paginate($filters, $perPage);
    }

    public function show(int $id): TravelOrderGroup
    {
        return $this->repository->findOrFail($id);
    }

    public function myGroups(int $userId): Collection
    {
        return $this->repository->myGroups($userId);
    }

    public function activityCategories(): array
    {
        return ActivityCategory::options();
    }

    public function create(array $data): TravelOrderGroup
    {
        $memberIds = array_values(array_unique($data['members'] ?? []));
        unset($data['members']);
        if (count($memberIds) < 2) {
            throw ValidationException::withMessages(['members' => 'A group must have at least 2 members.']);
        }

        $data['created_by'] = auth()->id();
        $data['status'] = 'open';
        $data['opened_at'] = now();
        $data['travel_region'] = $this->resolveTravelRegion($data['region_id']);

        return DB::transaction(function () use ($data, $memberIds) {
            $group = $this->repository->create($data);
            $this->repository->addMembers($group, $memberIds);

            return $this->repository->findOrFail($group->id);
        });
    }

    public function update(int $id, array $data): TravelOrderGroup
    {
        $group = $this->repository->findOrFail($id);
        $this->ensureStatus($group, ['open'], 'Only open groups can be updated.');

        $memberIds = isset($data['members']) ? array_values(array_unique($data['members'])) : null;
        unset($data['members'], $data['departments'], $data['status'], $data['created_by'], $data['opened_at'], $data['closed_at']);
        if ($memberIds !== null && count($memberIds) < 2) {
            throw ValidationException::withMessages(['members' => 'A group must have at least 2 members.']);
        }

        if (isset($data['region_id'])) {
            $data['travel_region'] = $this->resolveTravelRegion($data['region_id']);
        }

        return DB::transaction(function () use ($group, $data, $memberIds) {
            $this->repository->update($group, $data);
            if ($memberIds !== null) {
                $removedIds = $group->members()->whereNotIn('user_id', $memberIds)->pluck('user_id');
                $this->ensureMembersCanBeRemoved($group, $removedIds);

                $group->members()->whereNotIn('user_id', $memberIds)->delete();
                $this->repository->addMembers($group, $memberIds);
            }

            return $this->repository->findOrFail($group->id);
        });
    }

    public function delete(int $id): void
    {
        $group = $this->repository->findOrFail($id);
        $this->ensureStatus($group, ['open'], 'Only open groups can be deleted.');
        $this->repository->delete($group);
    }

    public function open(int $id): TravelOrderGroup
    {
        $group = $this->repository->findOrFail($id);
        $this->ensureStatus($group, ['open'], 'The group is already open.');

        return $group;
    }

    public function close(int $id): TravelOrderGroup
    {
        $group = $this->repository->findOrFail($id);
        $this->ensureStatus($group, ['open'], 'Only open groups can be closed.');

        return $this->repository->update($group, ['status' => 'closed', 'closed_at' => now()]);
    }

    public function addMembers(int $id, array $userIds): TravelOrderGroup
    {
        $group = $this->repository->findOrFail($id);
        $this->ensureStatus($group, ['open'], 'Members can only be changed in open groups.');
        $this->repository->addMembers($group, array_values(array_unique($userIds)));
        if ($group->members()->count() < 2) {
            throw ValidationException::withMessages(['members' => 'A group must have at least 2 members.']);
        }

        return $this->repository->findOrFail($id);
    }

    public function removeMember(int $id, int $userId): TravelOrderGroup
    {
        $group = $this->repository->findOrFail($id);
        $this->ensureStatus($group, ['open'], 'Members cannot be changed in a closed group.');
        if ($group->members()->count() <= 2) {
            throw ValidationException::withMessages(['members' => 'A group must have at least 2 members.']);
        }
        $this->ensureMembersCanBeRemoved($group, collect([$userId]));
        $this->repository->removeMember($group, $userId);

        return $this->repository->findOrFail($id);
    }

    protected function ensureStatus(TravelOrderGroup $group, array $allowed, string $message): void
    {
        if (! in_array($group->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }

    protected function resolveTravelRegion(int $regionId): string
    {
        $region = $this->masterRegionRepository->find($regionId);

        return match ($region?->code) {
            'DN' => 'Domestic',
            'LN-SG' => 'Singapore',
            default => 'Overseas',
        };
    }

    protected function ensureMembersCanBeRemoved(TravelOrderGroup $group, $userIds): void
    {
        if ($userIds->isEmpty()) {
            return;
        }

        $hasSubmitted = $group->travelOrders()
            ->whereIn('user_id', $userIds)
            ->where('status', '!=', 'draft')
            ->exists();

        if ($hasSubmitted) {
            throw ValidationException::withMessages(['members' => 'Members who have already submitted a Travel Order cannot be removed from the group.']);
        }
    }
}
