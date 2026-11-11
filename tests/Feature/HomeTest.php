<?php

namespace Tests\Feature;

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

    public function test_selecting_activity_starts_timer(): void
    {
        $activity = Activity::factory()->system()->create();

        Livewire::test(\App\Livewire\Home::class)
            ->call('selectActivity', $activity->id)
            ->assertSet('timerActive', true)
            ->assertSet('timerDuration', 1)
            ->assertSet('selectedActivityForTimer', $activity->id);
    }

    public function test_selecting_non_system_activity_does_nothing(): void
    {
        $userActivity = Activity::factory()->create();

        Livewire::test(\App\Livewire\Home::class)
            ->call('selectActivity', $userActivity->id)
            ->assertSet('timerActive', false);
    }

    public function test_timer_completed_as_guest_does_not_save_entry(): void
    {
        $activity = Activity::factory()->system()->create();

        Livewire::test(\App\Livewire\Home::class)
            ->call('selectActivity', $activity->id)
            ->dispatch('timer-completed');

        $this->assertDatabaseCount('entries', 0);
    }

    public function test_timer_completed_as_authenticated_user_saves_entry(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->system()->create();

        Livewire::actingAs($user)
            ->test(\App\Livewire\Home::class)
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

        Livewire::test(\App\Livewire\Home::class)
            ->call('selectActivity', $activity->id)
            ->dispatch('timer-completed')
            ->assertSessionHas('message');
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
            ->test(\App\Livewire\Home::class)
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

        Livewire::test(\App\Livewire\Home::class)
            ->call('selectActivity', $activity->id)
            ->call('stopTimer')
            ->assertSessionHas('message', 'Session cancelled.');
    }

    public function test_stop_timer_deactivates_timer(): void
    {
        $activity = Activity::factory()->system()->create();

        Livewire::test(\App\Livewire\Home::class)
            ->call('selectActivity', $activity->id)
            ->assertSet('timerActive', true)
            ->call('stopTimer')
            ->assertSet('timerActive', false);
    }
}
