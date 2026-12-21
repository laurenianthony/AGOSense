<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'approved@example.com',
            'password' => 'StrongPass1!',
            'is_approved' => true,
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'approved@example.com',
            'password' => 'WrongPass1!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create([
            'email' => 'approved@example.com',
            'password' => 'StrongPass1!',
            'is_approved' => true,
        ]);

        $login = $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'StrongPass1!',
        ])->assertOk();

        $token = $login->json('access_token');

        $this->withToken($token)
            ->postJson('/api/v1/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/dashboard')
            ->assertUnauthorized();
    }

    public function test_password_change_rejects_an_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'StrongPass1!',
            'is_approved' => true,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/account/password', [
                'current_password' => 'WrongPass1!',
                'password' => 'AnotherStrong2!',
                'password_confirmation' => 'AnotherStrong2!',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');
    }

    public function test_password_change_rejects_a_weak_new_password(): void
    {
        $user = User::factory()->create([
            'password' => 'StrongPass1!',
            'is_approved' => true,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/account/password', [
                'current_password' => 'StrongPass1!',
                'password' => 'weak',
                'password_confirmation' => 'weak',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }
}
