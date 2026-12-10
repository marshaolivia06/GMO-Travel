<?php

namespace Modules\TravelExpenseReport\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\TravelExpenseReport\Models\TravelExpenseReport;
use Spatie\Activitylog\Models\Activity;

class ActivityLogRepository
{
    /** @return Collection<int, Activity> */
    public function historyFor(TravelExpenseReport $report): Collection
    {
        return Activity::with('causer')
            ->where('log_name', 'travel-expense-report')
            ->where('subject_type', $report->getMorphClass())
            ->where('subject_id', $report->id)
            ->orderBy('id')
            ->get();
    }

    // Activity log TER - aktivitas tercatat mulai dari submit, submit membuka round baru
    public function submittedCountFor(TravelExpenseReport $report): int
    {
        return Activity::where('log_name', 'travel-expense-report')
            ->where('subject_type', $report->getMorphClass())
            ->where('subject_id', $report->id)
            ->where('event', 'submitted')
            ->count();
    }
}
