<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Alap admin felhasználó — productionben is biztonságosan futtatható.
     *
     * A belépési adatok környezeti változókból jönnek:
     *   ADMIN_NAME     (alapértelmezett: Adminisztrátor)
     *   ADMIN_EMAIL    (alapértelmezett: admin@example.com)
     *   ADMIN_PASSWORD (alapértelmezett: password — productionben MINDENKÉPPEN állítsd be!)
     *
     * Újrafuttatva frissíti a jelszót is (updateOrCreate), így biztonságos
     * jelszórotációra is használható.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@example.com')],
            [
                'name' => env('ADMIN_NAME', 'Adminisztrátor'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ],
        );
    }
}
