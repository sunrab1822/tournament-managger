<?php

namespace Database\Seeders;

use App\Enums\GameStatus;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Models\Game;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Services\GameTimerService;
use App\Services\RoundRobinGenerator;
use App\Services\ScoringService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo adatok: admin, bírók, egy verseny generált sorsolással,
     * néhány befejezett meccsel és egy élő meccsel.
     */
    public function run(): void
    {
        // --- Felhasználók ---
        $admin = User::create([
            'name' => 'Adminisztrátor',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        $referee1 = User::create([
            'name' => 'Kovács Péter',
            'email' => 'biro@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Referee,
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Nagy Anna',
            'email' => 'biro2@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Referee,
            'email_verified_at' => now(),
        ]);

        // --- Verseny ---
        $tournament = Tournament::create([
            'name' => 'Demo Kupa 2026',
            'status' => TournamentStatus::Active,
            'win_points' => 3,
            'draw_points' => 1,
            'loss_points' => 0,
            'match_duration_seconds' => 600,
        ]);

        // --- Csapatok ---
        $teamData = [
            ['Vértes AC', 'VAC', '#dc2626'],
            ['Hegyvidék FC', 'HFC', '#2563eb'],
            ['Duna SC', 'DSC', '#16a34a'],
            ['Tópart SE', 'TSE', '#eab308'],
            ['Városi Ifjak', 'VIF', '#9333ea'],
            ['Ércbányászok', 'ÉRC', '#ea580c'],
        ];

        foreach ($teamData as [$name, $short, $color]) {
            Team::create([
                'tournament_id' => $tournament->id,
                'name' => $name,
                'short_name' => $short,
                'color' => $color,
            ]);
        }

        // --- Sorsolás ---
        (new RoundRobinGenerator)->generate($tournament);

        // --- Néhány befejezett meccs eseményekkel (1-2. forduló) ---
        $scoring = new ScoringService;
        $timer = new GameTimerService;

        $finishedGames = Game::where('tournament_id', $tournament->id)
            ->where('round', '<=', 2)
            ->orderBy('id')
            ->get();

        foreach ($finishedGames as $game) {
            $game->forceFill([
                'status' => GameStatus::Live,
                'started_at' => now()->subHours(2),
            ])->save();

            // Véletlenszerű, de determinisztikusnak tűnő pontok mindkét csapatnak
            $homePoints = [3, 5, 2, 8, 4, 6];
            $awayPoints = [1, 4, 2, 3, 4, 1];
            $idx = $game->id % count($homePoints);

            foreach (str_split((string) $homePoints[$idx]) as $digit) {
                $scoring->addPoints($game->refresh(), $game->homeTeam, (int) $digit, $referee1);
            }
            foreach (str_split((string) $awayPoints[$idx]) as $digit) {
                $scoring->addPoints($game->refresh(), $game->awayTeam, (int) $digit, $referee1);
            }

            $timer->finish($game->refresh());
            $game->forceFill(['finished_at' => now()->subHours(2)])->save();
        }

        // --- Egy élő meccs a 3. fordulóból ---
        $liveGame = Game::where('tournament_id', $tournament->id)
            ->where('round', 3)
            ->orderBy('id')
            ->first();

        if ($liveGame) {
            $liveGame->forceFill([
                'status' => GameStatus::Live,
                'started_at' => now()->subMinutes(3),
                'timer_ends_at' => now()->addSeconds(420),
            ])->save();

            $scoring->addPoints($liveGame->refresh(), $liveGame->homeTeam, 2, $referee1);
            $scoring->addPoints($liveGame->refresh(), $liveGame->awayTeam, 1, $referee1);
            $scoring->addPoints($liveGame->refresh(), $liveGame->awayTeam, 2, $referee1);
        }

        // --- Kieséses demo verseny ---
        $knockout = Tournament::create([
            'name' => 'Kieséses Kupa 2026',
            'status' => TournamentStatus::Active,
            'format' => \App\Enums\TournamentFormat::Knockout,
            'match_duration_seconds' => 600,
        ]);

        $knockoutTeams = [
            ['Budafoki Molnárka', 'BMK', '#0ea5e9'],
            ['Kertvárosi Vadászok', 'KVA', '#65a30d'],
            ['Szigeti Szitakötők', 'SSZ', '#d946ef'],
            ['Halastó HV', 'HHV', '#f43f5e'],
            ['Malomhegyi Partizánok', 'MPA', '#14b8a6'],
            ['Völgyvári Oroszlánok', 'VOR', '#f97316'],
            ['Köveskút Kékjei', 'KÖK', '#3b82f6'],
            ['Mezőföldi Sasok', 'MSA', '#a855f7'],
        ];

        foreach ($knockoutTeams as [$name, $short, $color]) {
            Team::create([
                'tournament_id' => $knockout->id,
                'name' => $name,
                'short_name' => $short,
                'color' => $color,
            ]);
        }

        (new \App\Services\BracketGenerator)->generate($knockout);

        // Negyeddöntők lejátszva — a továbbjutás automatikusan történik
        foreach (Game::where('tournament_id', $knockout->id)->where('round', 1)->orderBy('id')->get() as $i => $qgame) {
            $qgame->forceFill([
                'status' => GameStatus::Live,
                'started_at' => now()->subHours(3),
            ])->save();

            $homePts = [4, 2, 6, 3][$i % 4];
            $awayPts = [2, 3, 1, 5][$i % 4]; // soha nem egyenlő — döntetlen tiltott kiesésnél

            foreach (str_split((string) $homePts) as $digit) {
                $scoring->addPoints($qgame->refresh(), $qgame->homeTeam, (int) $digit, $referee1);
            }
            foreach (str_split((string) $awayPts) as $digit) {
                $scoring->addPoints($qgame->refresh(), $qgame->awayTeam, (int) $digit, $referee1);
            }

            $timer->finish($qgame->refresh());
            $qgame->forceFill(['finished_at' => now()->subHours(3)])->save();
        }

        // Egy elődöntő éppen zajlik
        $semiLive = Game::where('tournament_id', $knockout->id)->where('round', 2)->orderBy('id')->first();
        if ($semiLive && $semiLive->home_team_id && $semiLive->away_team_id) {
            $semiLive->forceFill([
                'status' => GameStatus::Live,
                'started_at' => now()->subMinutes(4),
                'timer_ends_at' => now()->addSeconds(360),
            ])->save();

            $scoring->addPoints($semiLive->refresh(), $semiLive->homeTeam, 3, $referee1);
            $scoring->addPoints($semiLive->refresh(), $semiLive->awayTeam, 2, $referee1);
        }
    }
}
