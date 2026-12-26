<?php

namespace Tests\Feature;

use App\Livewire\Activities;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ActivitiesTest extends TestCase
{
    use RefreshDatabase;

    public function test_time_signature_is_read_from_alpha_tex(): void
    {
        $this->assertSame('3/4', Activities::timeSignatureFromTex('\ts 3 4 :8 1.1 2.1'));
        $this->assertSame('6/8', Activities::timeSignatureFromTex('\ts (6 8) :8 1.1'));
        $this->assertSame('4/4', Activities::timeSignatureFromTex(':8 1.1 2.1'));
        $this->assertSame('5/4', Activities::timeSignatureFromTex(':8 1.1', '5/4'));
    }

    public function test_creating_an_activity_stores_the_time_signature_from_its_tex(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->create(['user_id' => $user->id]);

        Livewire::actingAs($user)->test(Activities::class)
            ->set('name', 'Waltz')
            ->set('goal_id', $goal->id)
            ->set('enableAlphaTab', true)
            ->set('alphaTabTex', '\ts 3 4 :4 1.1 2.1 3.1')
            ->call('create');

        $activity = $user->activities()->firstOrFail();
        $this->assertSame('3/4', $activity->getAlphaTabSetting('default_time_signature'));
    }
}
