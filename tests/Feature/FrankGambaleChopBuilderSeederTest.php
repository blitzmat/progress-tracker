<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Goal;
use App\Models\Routine;
use Database\Seeders\FrankGambaleChopBuilderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrankGambaleChopBuilderSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_shared_goal_with_alpha_tab_activities_idempotently(): void
    {
        $this->seed(FrankGambaleChopBuilderSeeder::class);
        $this->seed(FrankGambaleChopBuilderSeeder::class);

        $goal = Goal::where('name', 'like', 'Frank Gambale%')->sole();
        $this->assertNull($goal->user_id);
        $this->assertGreaterThanOrEqual(7, $goal->activities->count());
        $this->assertTrue($goal->activities->every(fn (Activity $a) => $a->hasAlphaTab()));
    }

    public function test_triplet_exercises_have_twelve_notes_per_bar(): void
    {
        $this->seed(FrankGambaleChopBuilderSeeder::class);

        $tex = Activity::where('name', 'Round 1 – Example 1 (Key of C)')->sole()->widget_settings['alpha_tab']['tex'];

        $this->assertCount(2, array_filter(explode('|', $tex), fn ($bar) => trim($bar) !== ''));
        $this->assertSame(24, substr_count($tex, '{tu 3}'));
    }

    public function test_seeder_creates_one_shared_routine_per_round_looping_each_exercise_eight_times(): void
    {
        $this->seed(FrankGambaleChopBuilderSeeder::class);
        $this->seed(FrankGambaleChopBuilderSeeder::class);

        $routines = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round%')->get();
        $this->assertGreaterThanOrEqual(10, $routines->count());
        $this->assertSame($routines->count(), $routines->pluck('name')->unique()->count());

        $round1 = $routines->first(fn (Routine $r) => str_starts_with($r->name, 'Chop Builder – Round 1: Warm-Up'));
        $items = $round1->items()->with('activity')->orderBy('position')->get();

        $this->assertGreaterThanOrEqual(7, $items->count());
        foreach ($items as $item) {
            $loopBars = count(array_filter(explode('|', $item->activity->widget_settings['alpha_tab']['tex']), fn ($bar) => trim($bar) !== ''));
            $this->assertSame($loopBars * 8, $item->bars);
        }
    }

    public function test_routines_follow_round_table_with_120_bpm(): void
    {
        $this->seed(FrankGambaleChopBuilderSeeder::class);

        $this->assertTrue(Routine::whereNull('user_id')->where('name', 'Chop Builder – Round 9: Legato')->exists());
        $this->assertTrue(Routine::whereNull('user_id')->where('name', 'Chop Builder – Round 10: Cool Down')->exists());
        $this->assertSame(0, Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 8: Sweep Picking Triad%')->count());
        $this->assertSame(
            [120],
            Routine::where('name', 'like', 'Chop Builder – Round%')->first()->items->pluck('tempo')->unique()->values()->all(),
        );
    }
}
