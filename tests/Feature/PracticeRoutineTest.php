<?php

namespace Tests\Feature;

use App\Livewire\PracticeRoutine;
use App\Models\Activity;
use App\Models\Routine;
use App\Models\RoutineItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PracticeRoutineTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function notation(): array
    {
        return ['alpha_tab' => ['tex' => ':8 1.1 2.1 | 3.1 4.1', 'default_tempo' => 90, 'default_time_signature' => '4/4']];
    }

    public function test_guests_are_redirected(): void
    {
        $this->get(route('practice-routine'))->assertRedirect(route('login'));
    }

    public function test_user_can_create_routine_and_add_items(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create(['widget_settings' => $this->notation()]);

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->set('newRoutineName', 'Warm up')
            ->call('createRoutine')
            ->set('itemActivityId', $activity->id)
            ->set('itemBars', 16)
            ->set('itemTempo', 100)
            ->set('itemTimeSignature', '3/4')
            ->call('addItem')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('routine_items', [
            'activity_id' => $activity->id, 'bars' => 16, 'tempo' => 100, 'time_signature' => '3/4',
        ]);
    }

    public function test_item_bars_are_validated(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create();

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->set('newRoutineName', 'R')
            ->call('createRoutine')
            ->set('itemActivityId', $activity->id)
            ->set('itemBars', 0)
            ->call('addItem')
            ->assertHasErrors('itemBars');
    }

    public function test_cannot_touch_another_users_routine(): void
    {
        $user = User::factory()->create();
        $item = RoutineItem::factory()->create();

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('selectRoutine', $item->routine_id)
            ->assertSet('selectedRoutineId', null)
            ->call('removeItem', $item->id);

        $this->assertModelExists($item);
    }

    public function test_tempo_percent_scales_segment_tempos_and_is_clamped(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create(['widget_settings' => $this->notation()]);
        $routine = Routine::factory()->for($user)->create();
        RoutineItem::factory()->for($routine)->create(['activity_id' => $activity->id, 'position' => 0, 'tempo' => 100]);

        $component = Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('selectRoutine', $routine->id)
            ->set('tempoPercent', 80)
            ->call('startRoutine');
        $this->assertSame(80, $component->get('routineSegments')[0]['tempo']);

        $component->call('stopTimer')->set('tempoPercent', 500)->call('startRoutine');
        $this->assertSame(200, $component->get('routineSegments')[0]['tempo']);
    }

    public function test_start_builds_one_segment_per_item_with_defaults_and_rest_for_plain_activities(): void
    {
        $user = User::factory()->create();
        $notated = Activity::factory()->system()->create(['widget_settings' => $this->notation()]);
        $plain = Activity::factory()->system()->create();
        $routine = Routine::factory()->for($user)->create();
        RoutineItem::factory()->for($routine)->create(['activity_id' => $notated->id, 'position' => 0, 'bars' => 4]);
        RoutineItem::factory()->for($routine)->create(['activity_id' => $plain->id, 'position' => 1, 'bars' => 2, 'tempo' => 60, 'time_signature' => '3/4']);

        $component = Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('selectRoutine', $routine->id)
            ->call('startRoutine')
            ->assertSet('running', true)
            ->assertSet('timerActive', true);

        $segments = $component->get('routineSegments');

        $this->assertCount(2, $segments);
        $this->assertEquals(
            ['bars' => 4, 'tempo' => 90, 'time_signature' => '4/4', 'tex' => ':8 1.1 2.1 | 3.1 4.1'],
            collect($segments[0])->only(['bars', 'tempo', 'time_signature', 'tex'])->all()
        );
        $this->assertEquals(
            ['bars' => 2, 'tempo' => 60, 'time_signature' => '3/4', 'tex' => ''],
            collect($segments[1])->only(['bars', 'tempo', 'time_signature', 'tex'])->all()
        );
    }

    public function test_segments_carry_the_item_count_in_bars_defaulting_to_none(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create(['widget_settings' => $this->notation()]);
        $routine = Routine::factory()->for($user)->create();
        RoutineItem::factory()->for($routine)->create(['activity_id' => $activity->id, 'position' => 0]);
        RoutineItem::factory()->for($routine)->create(['activity_id' => $activity->id, 'position' => 1, 'count_in_bars' => 1]);

        $segments = Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('selectRoutine', $routine->id)
            ->call('startRoutine')
            ->get('routineSegments');

        $this->assertSame([0, 1], array_column($segments, 'count_in_bars'));
    }

    public function test_item_completed_logs_one_entry_per_item_and_ends_after_the_last(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->for($user)->create();
        // 30 bars of 4/4 at 120 bpm = 60 seconds
        $first = RoutineItem::factory()->for($routine)->create(['position' => 0, 'bars' => 30, 'tempo' => 120]);
        $second = RoutineItem::factory()->for($routine)->create(['position' => 1, 'bars' => 90, 'tempo' => 120]);

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('selectRoutine', $routine->id)
            ->call('startRoutine')
            ->call('itemCompleted', 0)
            ->call('itemCompleted', 0)
            ->assertSet('running', true)
            ->call('itemCompleted', 5)
            ->call('itemCompleted', 1)
            ->assertSet('running', false)
            ->assertSet('timerActive', false);

        $this->assertDatabaseCount('entries', 2);
        $this->assertDatabaseHas('entries', ['user_id' => $user->id, 'activity_id' => $first->activity_id, 'duration' => 1]);
        $this->assertDatabaseHas('entries', ['user_id' => $user->id, 'activity_id' => $second->activity_id, 'duration' => 3]);
    }

    public function test_item_completed_is_ignored_when_not_running(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(PracticeRoutine::class)->call('itemCompleted', 0);

        $this->assertDatabaseCount('entries', 0);
    }

    public function test_user_can_edit_a_routine_item(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create();
        $other = Activity::factory()->system()->create();
        $routine = Routine::factory()->create(['user_id' => $user->id]);
        $item = RoutineItem::factory()->create(['routine_id' => $routine->id, 'activity_id' => $activity->id, 'bars' => 4]);

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('selectRoutine', $routine->id)
            ->call('editItem', $item->id)
            ->assertSet('editingBars', 4)
            ->set('editingActivityId', $other->id)
            ->set('editingBars', 12)
            ->set('editingTempo', 80)
            ->set('editingTimeSignature', '3/4')
            ->call('updateItem')
            ->assertHasNoErrors()
            ->assertSet('editingItemId', null);

        $this->assertDatabaseHas('routine_items', [
            'id' => $item->id, 'activity_id' => $other->id, 'bars' => 12, 'tempo' => 80, 'time_signature' => '3/4',
        ]);
    }

    public function test_item_edit_is_validated(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->create(['user_id' => $user->id]);
        $item = RoutineItem::factory()->create(['routine_id' => $routine->id, 'bars' => 4]);

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('selectRoutine', $routine->id)
            ->call('editItem', $item->id)
            ->set('editingBars', 0)
            ->call('updateItem')
            ->assertHasErrors(['editingBars']);

        $this->assertDatabaseHas('routine_items', ['id' => $item->id, 'bars' => 4]);
    }

    public function test_user_cannot_edit_another_users_item(): void
    {
        $user = User::factory()->create();
        $item = RoutineItem::factory()->create(['bars' => 4]);

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('editItem', $item->id)
            ->assertSet('editingItemId', null);
    }

    public function test_cancel_clears_item_edit_state(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->create(['user_id' => $user->id]);
        $item = RoutineItem::factory()->create(['routine_id' => $routine->id]);

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('editItem', $item->id)
            ->assertSet('editingItemId', $item->id)
            ->call('cancelEditItem')
            ->assertSet('editingItemId', null);
    }

    public function test_shared_routines_are_listed_and_can_be_started_by_any_user(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create(['widget_settings' => $this->notation()]);
        $shared = Routine::factory()->system()->create(['name' => 'Shared one']);
        RoutineItem::factory()->for($shared)->create(['activity_id' => $activity->id, 'bars' => 4]);

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->assertSee('Shared one')
            ->call('selectRoutine', $shared->id)
            ->assertSet('selectedRoutineId', $shared->id)
            ->call('startRoutine')
            ->assertSet('running', true);
    }

    public function test_shared_routines_cannot_be_changed(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create();
        $shared = Routine::factory()->system()->create();
        $item = RoutineItem::factory()->for($shared)->create(['activity_id' => $activity->id, 'bars' => 4]);

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('selectRoutine', $shared->id)
            ->set('itemActivityId', $activity->id)
            ->call('addItem')
            ->call('editItem', $item->id)
            ->assertSet('editingItemId', null)
            ->call('removeItem', $item->id)
            ->call('deleteRoutine', $shared->id);

        $this->assertDatabaseHas('routines', ['id' => $shared->id]);
        $this->assertSame(1, $shared->items()->count());
        $this->assertDatabaseHas('routine_items', ['id' => $item->id, 'bars' => 4]);
    }

    public function test_other_users_routines_are_not_visible(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->create(['name' => 'Secret']);

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->assertDontSee('Secret')
            ->call('selectRoutine', $routine->id)
            ->assertSet('selectedRoutineId', null);
    }

    public function test_shared_routine_can_be_copied(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create();
        $shared = Routine::factory()->system()->create(['name' => 'Shared one']);
        RoutineItem::factory()->for($shared)->create(['activity_id' => $activity->id, 'bars' => 8, 'tempo' => 70, 'position' => 0]);

        Livewire::actingAs($user)->test(PracticeRoutine::class)
            ->call('copyRoutine', $shared->id);

        $copy = $user->routines()->sole();
        $this->assertSame('Shared one (copy)', $copy->name);
        $this->assertDatabaseHas('routine_items', ['routine_id' => $copy->id, 'activity_id' => $activity->id, 'bars' => 8, 'tempo' => 70]);
        $this->assertSame(1, $shared->items()->count());
    }
}
