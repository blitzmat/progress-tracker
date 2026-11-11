<?php

namespace Tests\Feature;

use App\Livewire\Home;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_accessible_by_guests(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }

    public function test_home_page_is_accessible_by_authenticated_users(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
    }

    public function test_home_page_displays_system_activities(): void
    {
        $systemActivity = Activity::factory()->system()->create(['name' => 'Guitar Scales']);
        $userActivity = Activity::factory()->create(['name' => 'Private Activity']);

        $response = $this->get('/');

        $response->assertSee('Guitar Scales');
        $response->assertDontSee('Private Activity');
    }

    public function test_selecting_activity_makes_timer_ready_without_starting(): void
    {
        $activity = Activity::factory()->system()->create();

        Livewire::test(Home::class)
            ->call('selectActivity', $activity->id)
            ->assertSet('timerReady', true)
            ->assertSet('timerActive', false)
            ->assertSee('Start Timer')
            ->call('startTimer')
            ->assertSet('timerReady', false)
            ->assertSet('timerActive', true)
            ->assertSee('Stop Timer')
            ->assertSet('timerDuration', 1)
            ->assertSet('selectedActivityForTimer', $activity->id);
    }

    public function test_start_timer_without_selection_does_nothing(): void
    {
        Livewire::test(Home::class)
            ->call('startTimer')
            ->assertSet('timerActive', false);
    }

    public function test_selecting_non_system_activity_does_nothing(): void
    {
        $userActivity = Activity::factory()->create();

        Livewire::test(Home::class)
            ->call('selectActivity', $userActivity->id)
            ->assertSet('timerActive', false);
    }

    public function test_timer_completed_as_guest_does_not_save_entry(): void
    {
        $activity = Activity::factory()->system()->create();

        Livewire::test(Home::class)
            ->call('selectActivity', $activity->id)
            ->dispatch('timer-completed');

        $this->assertDatabaseCount('entries', 0);
    }

    public function test_timer_completed_as_authenticated_user_saves_entry(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create();

        Livewire::actingAs($user)
            ->test(Home::class)
            ->call('selectActivity', $activity->id)
            ->dispatch('timer-completed');

        $this->assertDatabaseHas('entries', [
            'user_id' => $user->id,
            'activity_id' => $activity->id,
            'duration' => 1,
        ]);
    }

    public function test_timer_completed_flashes_success_message(): void
    {
        $activity = Activity::factory()->system()->create();

        Livewire::test(Home::class)
            ->call('selectActivity', $activity->id)
            ->dispatch('timer-completed')
            ->assertSee('Practice session complete!');
    }

    public function test_timer_completed_saves_alphatable_widget_when_activity_has_notation(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create([
            'widget_settings' => [
                'alpha_tab' => [
                    'tex' => '\score { \bar { \beat { 1.4 } } }',
                    'default_tempo' => 100,
                    'default_volume' => 0.8,
                    'default_time_signature' => '4/4',
                ],
            ],
        ]);

        Livewire::actingAs($user)
            ->test(Home::class)
            ->call('selectActivity', $activity->id)
            ->dispatch('timer-completed');

        $this->assertDatabaseCount('entries', 1);
        $this->assertDatabaseHas('widgets', [
            'type' => 'alpha_tab',
        ]);
    }

    public function test_stop_timer_flashes_cancelled_message(): void
    {
        $activity = Activity::factory()->system()->create();

        Livewire::test(Home::class)
            ->call('selectActivity', $activity->id)
            ->call('stopTimer')
            ->assertSee('Session cancelled.');
    }

    public function test_stop_timer_deactivates_timer(): void
    {
        $activity = Activity::factory()->system()->create();

        Livewire::test(Home::class)
            ->call('selectActivity', $activity->id)
            ->call('startTimer')
            ->assertSet('timerActive', true)
            ->call('stopTimer')
            ->assertSet('timerActive', false);
    }

    public function test_bars_mode_logs_estimated_minutes_for_notated_activity(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create([
            'widget_settings' => ['alpha_tab' => [
                'tex' => ':8 1.1 2.1',
                'default_tempo' => 60,
                'default_time_signature' => '4/4',
            ]],
        ]);

        Livewire::actingAs($user)
            ->test(Home::class)
            ->call('selectActivity', $activity->id)
            ->set('timerMode', 'bars')
            ->set('timerBars', 30)
            ->call('startTimer')
            ->assertSet('timerMode', 'bars')
            ->dispatch('timer-completed');

        // 30 bars x 4s = 120s
        $this->assertDatabaseHas('entries', ['activity_id' => $activity->id, 'duration' => 2]);
    }

    public function test_bars_mode_falls_back_to_duration_without_notation(): void
    {
        $activity = Activity::factory()->system()->create();

        Livewire::test(Home::class)
            ->call('selectActivity', $activity->id)
            ->set('timerMode', 'bars')
            ->call('startTimer')
            ->assertSet('timerMode', 'duration');
    }
}
