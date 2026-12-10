<?php

declare(strict_types=1);

namespace App\Observers;

use App\Helpers\CurrentActor;
use Illuminate\Database\Eloquent\Model;

final class BlameableObserver
{
    public function creating(Model $model): void
    {
        $actor = CurrentActor::id();

        if ($actor === null) {
            return;
        }

        $model->setAttribute('created_by', $actor);
        $model->setAttribute('updated_by', $actor);
    }

    public function updating(Model $model): void
    {
        $actor = CurrentActor::id();

        if ($actor === null) {
            return;
        }

        $model->setAttribute('updated_by', $actor);
    }

    public function deleting(Model $model): void
    {
        $actor = CurrentActor::id();

        if ($actor === null) {
            return;
        }

        if (method_exists($model, 'isForceDeleting') && $model->isForceDeleting()) {
            return;
        }

        $model->setAttribute('deleted_by', $actor);

        $model->newQueryWithoutScopes()
            ->whereKey($model->getKey())
            ->update(['deleted_by' => $actor]);
    }
}
