<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Goal;
use App\Models\Routine;
use App\Models\RoutineItem;
use Database\Seeders\ChopBuilderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChopBuilderSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_shared_goal_with_alpha_tab_activities_idempotently(): void
    {
        $this->seed(ChopBuilderSeeder::class);
        $this->seed(ChopBuilderSeeder::class);

        $goal = Goal::where('name', 'Chop Builder')->sole();
        $this->assertNull($goal->user_id);
        $this->assertGreaterThanOrEqual(7, $goal->activities->count());
        $this->assertTrue($goal->activities->every(fn (Activity $a) => $a->hasAlphaTab()));
    }

    public function test_seeder_renames_legacy_goal_without_duplicating(): void
    {
        $legacy = Goal::factory()->create(['user_id' => null, 'name' => 'Frank Gambale – Chop Builder']);

        $this->seed(ChopBuilderSeeder::class);

        $this->assertSame($legacy->id, Goal::where('name', 'Chop Builder')->sole()->id);
        $this->assertSame(0, Goal::where('name', 'Frank Gambale – Chop Builder')->count());
    }

    public function test_activities_default_to_full_volume(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $goal = Goal::where('name', 'Chop Builder')->sole();
        $this->assertTrue($goal->activities->every(fn (Activity $a) => $a->getAlphaTabSetting('default_volume') == 1));
    }

    public function test_round_seven_examples_two_and_six_get_a_two_bar_count_in(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $items = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 7:%')->sole()
            ->items()->with('activity')->orderBy('position')->get();
        $countIns = $items->mapWithKeys(fn ($i) => [(int) preg_replace('/^Round 7 – Example (\\d+).*/', '$1', $i->activity->name) => $i->count_in_bars]);

        $this->assertSame(2, $countIns[2]);
        $this->assertSame(2, $countIns[6]);
        $this->assertSame([2, 6], $countIns->filter()->keys()->sort()->values()->all());
        $this->assertSame(0, RoutineItem::whereHas('routine', fn ($q) => $q->where('name', 'like', 'Chop Builder – Round 1:%'))->sum('count_in_bars'));
    }

    public function test_round_nine_examples_three_five_and_seven_get_a_two_bar_count_in(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $items = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 9:%')->sole()
            ->items()->with('activity')->orderBy('position')->get();
        $countIns = $items->mapWithKeys(fn ($i) => [(int) preg_replace('/^Round 9 – Example (\\d+).*/', '$1', $i->activity->name) => $i->count_in_bars]);

        $this->assertSame([3 => 2, 5 => 2, 7 => 2], $countIns->filter()->all());
    }

    public function test_round_ten_example_one_ties_every_repeated_chord(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $tex = Activity::where('name', 'like', 'Round 10 – Example 1 (%')->sole()->widget_settings['alpha_tab']['tex'];

        $this->assertStringContainsString(':8 (4.3 2.4 6.5) | :4 (-.3 -.4 -.5) {d}', $tex);
        $this->assertStringContainsString(':4 (-.3 -.4 -.5) {d} :8 (2.3 2.4 4.5) :2 (-.3 -.4 -.5)', $tex);
        $this->assertSame(30, substr_count($tex, '(-.'));
    }

    public function test_round_ten_examples_two_and_three_get_a_two_bar_count_in(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $items = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 10:%')->sole()
            ->items()->with('activity')->orderBy('position')->get();
        $countIns = $items->mapWithKeys(fn ($i) => [(int) preg_replace('/^Round 10 – Example (\\d+).*/', '$1', $i->activity->name) => $i->count_in_bars]);

        $this->assertSame([2 => 2, 3 => 2], $countIns->filter()->all());
    }

    public function test_round_ten_examples_loop_twice_in_the_routine(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $items = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 10:%')->sole()->items()->with('activity')->get();

        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $tex = $item->activity->widget_settings['alpha_tab']['tex'];
            $exampleBars = count(array_filter(explode('|', $tex), fn ($bar) => trim($bar) !== ''));
            $this->assertSame($exampleBars * 2, $item->bars, $item->activity->name);
        }
    }

    public function test_round_ten_example_two_plays_its_first_four_bars_twice(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $activity = Activity::where('name', 'like', 'Round 10 – Example 2%')->sole();
        $bars = array_values(array_filter(array_map('trim', explode('|', $activity->widget_settings['alpha_tab']['tex'])), fn ($bar) => $bar !== ''));

        $this->assertCount(16, $bars);
        $this->assertSame(array_slice($bars, 0, 4), array_slice($bars, 4, 4));
        $this->assertSame(32, Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 10:%')->sole()->items()->where('activity_id', $activity->id)->value('bars'));
    }

    public function test_round_seven_example_four_routine_item_is_eight_bars(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $item = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 7:%')->sole()
            ->items()->whereHas('activity', fn ($q) => $q->where('name', 'like', 'Round 7 – Example 4 (%'))->sole();

        $this->assertSame(8, $item->bars);
    }

    public function test_round_four_examples_eight_onwards_move_to_round_eleven_after_round_ten(): void
    {
        $stale = Activity::factory()->system()->create(['goal_id' => Goal::factory()->create(['user_id' => null, 'name' => 'Chop Builder'])->id, 'name' => 'Round 4 – Example 8 (Melodic Minor Modes - Mode 1: G Melodic Minor)']);

        $this->seed(ChopBuilderSeeder::class);

        $this->assertSame('Round 11 – Example 1 (Melodic Minor Modes - Mode 1: G Melodic Minor)', $stale->fresh()->name);
        $this->assertSame(0, Activity::where('name', 'like', 'Round 4 – Example 8%')->count());

        $round4 = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 4:%')->sole();
        $this->assertSame(7, $round4->items()->count());

        $bonus = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 11: Bonus%')->sole();
        $this->assertSame(17, $bonus->items()->count());
        $this->assertTrue(Activity::where('name', 'like', 'Round 11 – Example 1 (Melodic Minor Modes - Mode 1%')->exists());
        $this->assertTrue(Activity::where('name', 'like', 'Round 11 – Example 17 (Scale 3: A Whole-Tone)')->exists());
    }

    public function test_round_five_examples_one_to_four_start_with_an_eighth_note_version(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        foreach ([1 => [1, 4, 24], 2 => [1, 4, 24], 3 => [2, 8, 24], 4 => [2, 4, 32]] as $number => [$eighthCycles, $sixteenthCycles, $bars]) {
            $tex = Activity::where('name', 'like', "Round 5 – Example {$number} (%")->sole()->widget_settings['alpha_tab']['tex'];

            $this->assertStringStartsWith(':8 ', $tex);
            $this->assertSame($eighthCycles, substr_count($tex, ':8'));
            $this->assertSame($sixteenthCycles, substr_count($tex, ':16'));
            $this->assertCount($bars, array_filter(explode('|', $tex), fn ($bar) => trim($bar) !== ''));
        }
    }

    public function test_triplet_exercises_have_twelve_notes_per_bar(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $tex = Activity::where('name', 'Round 1 – Example 1 (Key of C)')->sole()->widget_settings['alpha_tab']['tex'];

        $this->assertCount(2, array_filter(explode('|', $tex), fn ($bar) => trim($bar) !== ''));
        $this->assertSame(24, substr_count($tex, '{tu 3}'));
    }

    public function test_seeder_creates_one_shared_routine_per_round_looping_each_exercise_to_about_sixteen_bars(): void
    {
        $this->seed(ChopBuilderSeeder::class);
        $this->seed(ChopBuilderSeeder::class);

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

    public function test_round_one_uses_eight_bars_for_examples_six_and_seven_and_round_two_repeats_six_to_eight(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $round1 = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 1:%')->sole()
            ->items()->with('activity')->orderBy('position')->get();
        $this->assertSame(16, $round1[0]->bars);
        $this->assertSame(8, $round1[5]->bars);
        $this->assertSame(8, $round1[6]->bars);

        $round2 = Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 2:%')->sole()
            ->items()->with('activity')->orderBy('position')->get();
        $numbers = $round2->map(fn ($i) => (int) preg_replace('/^Round 2 – Example (\\d+).*/', '$1', $i->activity->name))->all();
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 6, 7, 8, 9], $numbers);
    }

    public function test_routines_follow_round_table_with_120_bpm(): void
    {
        $this->seed(ChopBuilderSeeder::class);

        $this->assertTrue(Routine::whereNull('user_id')->where('name', 'Chop Builder – Round 9: Legato')->exists());
        $this->assertTrue(Routine::whereNull('user_id')->where('name', 'Chop Builder – Round 10: Cool Down')->exists());
        $this->assertSame(0, Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Round 8: Sweep Picking Triad%')->count());
        $this->assertSame(
            [120],
            Routine::where('name', 'like', 'Chop Builder – Round%')->first()->items->pluck('tempo')->unique()->values()->all(),
        );
    }
}
