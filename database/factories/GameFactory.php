<?php

namespace Database\Factories;

use App\Enums\GameStatus;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Game>
 */
class GameFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'home_team_id' => Team::factory(),
            'away_team_id' => Team::factory(),
            'round' => 1,
            'status' => GameStatus::Scheduled,
            'home_score' => 0,
            'away_score' => 0,
            'duration_seconds' => 600,
            'remaining_seconds' => 600,
        ];
    }
}
