<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MatchEvent>
 */
class MatchEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'match_id' => Game::factory(),
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'points' => fake()->randomElement([1, 2, 3]),
        ];
    }
}
