<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Goal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class ListCache
{
    private const TTL_SECONDS = 3600;

    private const VERSION_KEY = 'lists.shared_version';

    /**
     * Goals (with activities) visible to the user: own plus shared.
     *
     * @return Collection<int, Goal>
     */
    public static function goalsForUser(int $userId): Collection
    {
        return Cache::remember(self::key($userId, 'goals'), self::TTL_SECONDS, fn () => Goal::with('activities')
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhereNull('user_id');
            })
            ->orderBy('name')
            ->get());
    }

    /**
     * Activities (with goal) visible to the user: own plus shared.
     *
     * @return Collection<int, Activity>
     */
    public static function activitiesForUser(int $userId): Collection
    {
        return Cache::remember(self::key($userId, 'activities'), self::TTL_SECONDS, fn () => Activity::with('goal')
            ->select('activities.*')
            ->join('goals', 'activities.goal_id', '=', 'goals.id')
            ->where(function ($q) use ($userId) {
                $q->where('activities.user_id', $userId)->orWhereNull('activities.user_id');
            })
            ->orderBy('goals.name')
            ->orderBy('activities.name')
            ->get());
    }

    /**
     * Shared goals that have shared activities, with activity counts.
     *
     * @return Collection<int, Goal>
     */
    public static function sharedGoals(): Collection
    {
        return Cache::remember(self::key(null, 'goals'), self::TTL_SECONDS, fn () => Goal::whereHas('activities', fn ($q) => $q->whereNull('user_id'))
            ->withCount(['activities' => fn ($q) => $q->whereNull('user_id')])
            ->orderBy('name')
            ->get());
    }

    /**
     * Invalidate caches affected by a change to a record owned by $userId (null = shared, affects everyone).
     */
    public static function flush(?int $userId): void
    {
        if ($userId === null) {
            Cache::add(self::VERSION_KEY, 1);
            Cache::increment(self::VERSION_KEY);

            return;
        }

        Cache::forget(self::key($userId, 'goals'));
        Cache::forget(self::key($userId, 'activities'));
    }

    private static function sharedVersion(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
    }

    private static function key(?int $userId, string $name): string
    {
        return 'lists.v'.self::sharedVersion().'.'.($userId ?? 'shared').'.'.$name;
    }
}
