<?php

namespace Database\Factories;

use App\Enums\TournamentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tournament>
 */
class TournamentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true).' kupa',
            'status' => TournamentStatus::Active,
            'win_points' => 3,
            'draw_points' => 1,
            'loss_points' => 0,
            'match_duration_seconds' => 600,
        ];
    }
}
