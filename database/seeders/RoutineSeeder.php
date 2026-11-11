<?php

namespace Database\Seeders;

use App\Models\Routine;
use App\Models\RoutineItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class RoutineSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();

        if (! $user) {
            return;
        }

        Routine::factory()
            ->for($user)
            ->has(RoutineItem::factory()->count(2)->sequence(['position' => 0], ['position' => 1]), 'items')
            ->create(['name' => 'Sample routine']);
    }
}
