<?php

namespace Modules\AnnualTicket\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\AnnualTicket\Models\AnnualTicket;
use Spatie\Activitylog\Models\Activity;

class ActivityLogRepository
{
    public function submittedCountFor(AnnualTicket $ticket): int
    {
        return Activity::where('log_name', 'annual-ticket')->where('subject_type', $ticket->getMorphClass())->where('subject_id', $ticket->id)->where('event', 'submitted')->count();
    }

    public function submittedLogFor(AnnualTicket $ticket): ?Activity
    {
        return Activity::with('causer')->where('log_name', 'annual-ticket')->where('subject_type', $ticket->getMorphClass())->where('subject_id', $ticket->id)->where('event', 'submitted')->first();
    }

    public function latestCancellationRequestFor(AnnualTicket $ticket): ?Activity
    {
        return Activity::with('causer')->where('log_name', 'annual-ticket')->where('subject_type', $ticket->getMorphClass())->where('subject_id', $ticket->id)->where('event', 'cancel_requested')->latest('id')->first();
    }

    /** @return Collection<int, Activity> */
    public function allForSubject(AnnualTicket $ticket): Collection
    {
        return Activity::with('causer')->where('log_name', 'annual-ticket')->where('subject_type', $ticket->getMorphClass())->where('subject_id', $ticket->id)->orderBy('id')->get();
    }
}
