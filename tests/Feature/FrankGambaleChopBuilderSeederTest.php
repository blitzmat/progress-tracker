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

    public function test_seeder_creates_one_shared_routine_per_round_looping_each_exercise_to_about_sixteen_bars(): void
    {
        $this->seed(FrankGambaleChopBuilderSeeder::class);
        $this->seed(FrankGambaleChopBuilderSeeder::class);

        $routines = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round%')->get();
        $this->assertGreaterThanOrEqual(10, $routines->count());
        $this->assertSame($routines->count(), $routines->pluck('name')->unique()->count());

        $round3 = $routines->first(fn (Routine $r) => str_starts_with($r->name, 'Chop Builder – Round 3:'));
        $items = $round3->items()->with('activity')->orderBy('position')->get();

        $this->assertGreaterThanOrEqual(7, $items->count());
        foreach ($items as $item) {
            $loopBars = count(array_filter(explode('|', $item->activity->widget_settings['alpha_tab']['tex']), fn ($bar) => trim($bar) !== ''));
            $this->assertSame($loopBars * max(1, min(8, intdiv(16, $loopBars))), $item->bars);
        }
    }

    public function test_round_one_uses_eight_bars_for_examples_one_and_six_and_round_two_repeats_six_to_eight(): void
    {
        $this->seed(FrankGambaleChopBuilderSeeder::class);

        $round1 = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 1:%')->sole()
            ->items()->with('activity')->orderBy('position')->get();
        $this->assertSame(8, $round1[0]->bars);
        $this->assertSame(8, $round1[5]->bars);

        $round2 = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 2:%')->sole()
            ->items()->with('activity')->orderBy('position')->get();
        $numbers = $round2->map(fn ($i) => (int) preg_replace('/^Round 2 – Example (\\d+).*/', '$1', $i->activity->name))->all();
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 6, 7, 8, 9], $numbers);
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
