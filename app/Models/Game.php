<?php

namespace App\Models;

use App\Enums\GameStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mérkőzés modell — a "matches" táblára mutat, mert a "Match" fenntartott szó PHP-ben.
 */
class Game extends Model
{
    /** @use HasFactory<\Database\Factories\GameFactory> */
    use HasFactory;

    protected $table = 'matches';

    protected $fillable = [
        'tournament_id',
        'home_team_id',
        'away_team_id',
        'round',
        'next_game_id',
        'next_slot',
        'status',
        'home_score',
        'away_score',
        'duration_seconds',
        'remaining_seconds',
        'timer_ends_at',
        'started_at',
        'finished_at',
        'scheduled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => GameStatus::class,
            'timer_ends_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'scheduled_at' => 'datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatchEvent::class, 'match_id');
    }

    /**
     * Hátralévő idő másodpercben a jelenlegi állapot alapján; negatív érték a túljátékot jelzi.
     */
    public function currentRemainingSeconds(): int
    {
        if ($this->status === GameStatus::Live && $this->timer_ends_at) {
            return (int) ceil(now()->diffInSeconds($this->timer_ends_at, false));
        }

        if ($this->status === GameStatus::Finished) {
            return 0;
        }

        return $this->remaining_seconds ?? $this->duration_seconds;
    }

    public function nextGame(): BelongsTo
    {
        return $this->belongsTo(Game::class, "next_game_id");
    }

    /**
     * Győztes csapat modellje — null, ha döntetlen vagy nincs eredmény.
     */
    public function winner(): ?Team
    {
        if ($this->home_score === $this->away_score) {
            return null;
        }

        return $this->home_score > $this->away_score ? $this->homeTeam : $this->awayTeam;
    }

    /**
     * Megjelenítési címke egy oldalhoz — hiányzó csapatnál továbbjutó-jelölés.
     */
    public function sideLabel(string $side): string
    {
        $team = $side === "home" ? $this->homeTeam : $this->awayTeam;

        if ($team) {
            return $team->displayName();
        }

        $feeder = Game::where("next_game_id", $this->id)->where("next_slot", $side)->first();

        return $feeder ? "továbbjutó" : "–";
    }
}
