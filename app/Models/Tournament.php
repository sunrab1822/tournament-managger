<?php

namespace App\Models;

use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournament extends Model
{
    /** @use HasFactory<\Database\Factories\TournamentFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'status',
        'format',
        'win_points',
        'draw_points',
        'loss_points',
        'match_duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'status' => TournamentStatus::class,
            'format' => TournamentFormat::class,
        ];
    }

    public function isKnockout(): bool
    {
        return $this->format === TournamentFormat::Knockout;
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function games(): HasMany
    {
        return $this->hasMany(Game::class);
    }
}
