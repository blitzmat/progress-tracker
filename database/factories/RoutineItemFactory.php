<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Routine;
use App\Models\RoutineItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoutineItem>
 */
class RoutineItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'routine_id' => Routine::factory(),
            'activity_id' => Activity::factory()->system(),
            'position' => 0,
            'bars' => 8,
            'count_in_bars' => 0,
            'tempo' => null,
            'time_signature' => null,
        ];
    }
}
