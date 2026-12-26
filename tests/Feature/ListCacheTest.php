<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Goal;
use App\Models\User;
use App\Support\ListCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ListCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_cached_collections_survive_a_serializing_store(): void
    {
        config(['cache.default' => 'file']);
        Cache::flush();
        Goal::factory()->create(['user_id' => null]);

        ListCache::goalsForUser(User::factory()->create()->id);
        $cached = ListCache::goalsForUser(User::first()->id);

        $this->assertInstanceOf(Goal::class, $cached->first());
        Cache::flush();
    }

    public function test_user_goals_are_cached_and_invalidated_on_change(): void
    {
        Cache::flush();
        $user = User::factory()->create();
        Goal::factory()->create(['user_id' => $user->id, 'name' => 'A']);

        $this->assertCount(1, ListCache::goalsForUser($user->id));

        Goal::factory()->create(['user_id' => $user->id, 'name' => 'B']);

        $this->assertCount(2, ListCache::goalsForUser($user->id));
    }

    public function test_shared_changes_invalidate_every_users_cache(): void
    {
        Cache::flush();
        $user = User::factory()->create();
        $goal = Goal::factory()->create(['user_id' => null, 'name' => 'Shared']);

        $this->assertCount(1, ListCache::goalsForUser($user->id));

        $goal->update(['name' => 'Renamed']);

        $this->assertSame('Renamed', ListCache::goalsForUser($user->id)->first()->name);
    }

    public function test_user_activities_cache_does_not_leak_between_users(): void
    {
        Cache::flush();
        [$a, $b] = User::factory()->count(2)->create();
        $goal = Goal::factory()->create(['user_id' => $a->id]);
        Activity::factory()->create(['user_id' => $a->id, 'goal_id' => $goal->id]);

        $this->assertCount(1, ListCache::activitiesForUser($a->id));
        $this->assertCount(0, ListCache::activitiesForUser($b->id));
    }
}
