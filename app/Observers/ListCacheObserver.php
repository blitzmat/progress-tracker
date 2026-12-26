<?php

namespace App\Observers;

use App\Models\Activity;
use App\Models\Goal;
use App\Support\ListCache;

class ListCacheObserver
{
    public function saved(Goal|Activity $model): void
    {
        ListCache::flush($model->user_id);

        if ($model->wasChanged('user_id')) {
            ListCache::flush($model->getOriginal('user_id'));
        }
    }

    public function deleted(Goal|Activity $model): void
    {
        ListCache::flush($model->user_id);
    }
}
