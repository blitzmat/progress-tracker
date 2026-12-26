<?php

namespace Tests\Feature;

use App\Livewire\Home;
use App\Models\Activity;
use App\Models\Goal;
use App\Models\Routine;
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

    public function test_home_page_lists_goals_with_system_activities(): void
    {
        $shared = Goal::factory()->create(['user_id' => null, 'name' => 'Shared Goal']);
        Activity::factory()->system()->create(['goal_id' => $shared->id, 'name' => 'Guitar Scales']);
        Activity::factory()->create(['name' => 'Private Activity', 'goal_id' => Goal::factory()->create(['name' => 'Private Goal'])->id]);

        $this->get('/')
            ->assertSee('Choose a Goal')
            ->assertSee('Shared Goal')
            ->assertDontSee('Private Goal')
            ->assertDontSee('Guitar Scales');
    }

    public function test_selecting_a_goal_shows_only_its_activities(): void
    {
        $goalA = Goal::factory()->create(['user_id' => null, 'name' => 'Goal A']);
        $goalB = Goal::factory()->create(['user_id' => null, 'name' => 'Goal B']);
        Activity::factory()->system()->create(['goal_id' => $goalA->id, 'name' => 'Scales']);
        Activity::factory()->system()->create(['goal_id' => $goalB->id, 'name' => 'Arpeggios']);
        Activity::factory()->create(['goal_id' => $goalA->id, 'name' => 'Private Activity']);

        $this->get(route('home.goal', $goalA->id))
            ->assertSee('Scales')
            ->assertDontSee('Arpeggios')
            ->assertDontSee('Private Activity')
            ->assertSee(route('home'), false);

        $this->get('/')
            ->assertSee(route('home.goal', $goalA->id), false)
            ->assertSee('Choose a Goal');
    }

    public function test_goal_activities_are_sorted_naturally(): void
    {
        $goal = Goal::factory()->create(['user_id' => null]);
        foreach (['Round 10', 'Round 2', 'Round 1'] as $name) {
            Activity::factory()->system()->create(['goal_id' => $goal->id, 'name' => $name]);
        }

        $this->get('/goal/'.$goal->id)->assertSeeInOrder(['Round 1', 'Round 2', 'Round 10']);
    }

    public function test_home_page_lists_shared_routines_linking_to_the_routine_page(): void
    {
        $shared = Routine::factory()->system()->create(['name' => 'Shared Warm up']);
        Routine::factory()->create(['name' => 'Private Routine']);

        $this->get('/')
            ->assertSee('Choose a Routine')
            ->assertSee('Shared Warm up')
            ->assertDontSee('Private Routine')
            ->assertSee(route('practice-routine', ['routine' => $shared->id]), false);
    }

    public function test_dark_mode_toggle_is_rendered(): void
    {
        $this->get('/')->assertSee('data-theme-toggle', false);
    }

    public function test_goal_can_be_deep_linked_via_path(): void
    {
        $goal = Goal::factory()->create(['user_id' => null, 'name' => 'Goal A']);
        Activity::factory()->system()->create(['goal_id' => $goal->id, 'name' => 'Scales']);

        $this->get('/goal/'.$goal->id)->assertSee('Scales')->assertSee('Back to goals');
    }

    public function test_invalid_goal_returns_not_found(): void
    {
        $private = Goal::factory()->create();
        Activity::factory()->create(['goal_id' => $private->id]);

        $this->get('/goal/'.$private->id)->assertNotFound();
        $this->get('/goal/999999')->assertNotFound();
    }

    public function test_legacy_query_string_redirects_to_goal_path(): void
    {
        $goal = Goal::factory()->create(['user_id' => null]);
        Activity::factory()->system()->create(['goal_id' => $goal->id]);

        $this->get('/?goal='.$goal->id)->assertRedirect(route('home.goal', $goal->id));
    }

    public function test_navigation_hides_authenticated_links_from_guests(): void
    {
        $this->get('/')
            ->assertDontSee(route('goals.index'))
            ->assertDontSee(route('activities.index'))
            ->assertDontSee(route('dashboard'))
            ->assertDontSee(route('practice-routine'))
            ->assertSee(route('login'));
    }

    public function test_navigation_shows_links_to_authenticated_users_and_logo_goes_home(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertSee(route('goals.index'))
            ->assertSee(route('activities.index'))
            ->assertSee(route('dashboard'))
            ->assertSee('<a href="'.route('home').'"', false);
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
