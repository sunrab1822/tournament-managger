<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_admin_is_redirected_to_admin_area(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($user);

        $this->get('/dashboard')->assertRedirect('/admin');
    }

    public function test_referee_is_redirected_to_referee_area(): void
    {
        $user = User::factory()->create(['role' => UserRole::Referee]);
        $this->actingAs($user);

        $this->get('/dashboard')->assertRedirect('/biro');
    }
}
