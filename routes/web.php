<?php

use App\Livewire\Admin;
use App\Livewire\Referee;
use App\Livewire\Viewer;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

/*
|--------------------------------------------------------------------------
| Nyilvános felület — belépés nélkül elérhető
|--------------------------------------------------------------------------
*/
Route::get('/', Viewer\TournamentList::class)->name('home');
Route::get('/verseny/{tournament}', Viewer\TournamentShow::class)->name('tournament.show');
Route::get('/merkozes/{game}', Viewer\LiveScoreboard::class)->name('game.show');
Route::get('/kijelzo/{tournament}', Viewer\DisplayBoard::class)->name('tournament.display');

/*
|--------------------------------------------------------------------------
| Szerepkör-alapú átirányítás belépés után
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', function () {
    return redirect(auth()->user()?->isAdmin()
        ? route('admin.dashboard')
        : route('referee.dashboard'));
})->middleware(['auth'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| Bíró felület — a bíró és az admin is használhatja
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:referee,admin'])->group(function () {
    Route::get('/biro', Referee\Dashboard::class)->name('referee.dashboard');
    Route::get('/biro/merkozes/{game}', Referee\GameControl::class)->name('referee.game');
});

/*
|--------------------------------------------------------------------------
| Admin felület
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/', Admin\Dashboard::class)->name('admin.dashboard');
    Route::get('/birok', Admin\RefereeManager::class)->name('admin.referees');
    Route::get('/versenyek', Admin\TournamentManager::class)->name('admin.tournaments');
    Route::get('/versenyek/{tournament}/csapatok', Admin\TeamManager::class)->name('admin.teams');
    Route::get('/versenyek/{tournament}/merkozesek', Admin\GameManager::class)->name('admin.games');
});

/*
|--------------------------------------------------------------------------
| Beállítások (starter kit)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
