<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'goal_id' => Goal::factory(),
            'name' => fake()->words(2, true),
            'description' => fake()->optional()->sentence(),
            'widget_settings' => null,
        ];
    }

    /**
     * Indicate that the activity is a shared system activity (no owner).
     */
    public function system(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
            'goal_id' => Goal::factory()->system(),
        ]);
    }
}
