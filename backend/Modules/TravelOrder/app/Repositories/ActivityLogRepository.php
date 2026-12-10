<?php

namespace Modules\TravelOrder\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

class ActivityLogRepository
{
    /** @return Collection<int, Activity> */
    public function getBySubject(Model $subject): Collection
    {
        return Activity::with('causer')
            ->where('log_name', 'travel-order')
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->orderBy('id')
            ->get();
    }

    public function countBySubjectAndEvent(Model $subject, string $event): int
    {
        return Activity::where('log_name', 'travel-order')
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->where('event', $event)
            ->count();
    }
}
