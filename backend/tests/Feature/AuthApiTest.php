<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_register_fetch_me_and_logout(): void
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Nabila Rahman',
            'email' => 'nabila@example.com',
            'phone' => '01712345679',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('user.email', 'nabila@example.com')
            ->assertJsonPath('user.phone', '+8801712345679')
            ->assertJsonStructure(['token', 'user' => ['id', 'full_name', 'email', 'role']]);

        $token = $res->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.email', 'nabila@example.com');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200);
    }

    public function test_duplicate_email_is_rejected_on_register(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Duplicate Customer',
            'email' => 'customer@drymunch.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_with_valid_and_invalid_credentials(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'customer@drymunch.com',
            'password' => 'wrongpass',
        ])->assertStatus(422);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'customer@drymunch.com',
            'password' => 'Customer@123456',
        ])->assertStatus(200)
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonStructure(['token']);
    }

    public function test_forgot_password_endpoint_returns_generic_success(): void
    {
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'customer@drymunch.com',
        ])->assertStatus(200);

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'nobody@drymunch.com',
        ])->assertStatus(200);
    }
}
