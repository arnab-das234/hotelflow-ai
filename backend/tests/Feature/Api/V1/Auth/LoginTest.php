<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Domain\Staff\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $email, string $password)
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);
    }

    public function test_staff_can_login_and_receive_a_token(): void
    {
        $user = User::factory()->role(StaffRole::Administrator)->create([
            'password' => 'secret123',
        ]);

        $response = $this->login($user->email, 'secret123');

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'user' => ['uuid', 'name', 'email', 'role', 'is_active', 'hotel' => ['uuid', 'name']],
            ])
            ->assertJsonPath('user.role', 'administrator')
            ->assertJsonPath('user.uuid', $user->uuid)
            ->assertJsonPath('user.hotel.name', $user->hotel->name);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
            'name' => 'staff-session',
        ]);
    }

    public function test_the_internal_integer_id_is_never_exposed(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $body = $this->login($user->email, 'secret123')->assertOk()->json('user');

        $this->assertArrayNotHasKey('id', $body);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->login($user->email, 'wrong-password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertGuest();
    }

    public function test_login_fails_for_an_unknown_email(): void
    {
        $this->login('nobody@seabreezeinn.example', 'secret123')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_requests_are_rate_limited_after_repeated_failures(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->login($user->email, 'wrong-password')->assertUnprocessable();
        }

        $this->login($user->email, 'wrong-password')->assertStatus(429);
    }

    public function test_a_disabled_account_cannot_login(): void
    {
        $user = User::factory()->create([
            'password' => 'secret123',
            'is_active' => false,
        ]);

        $this->login($user->email, 'secret123')
            ->assertForbidden()
            ->assertJsonPath('error_code', 'STAFF_ACCOUNT_DISABLED');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_still_works_after_a_token_authenticated_request_in_the_same_process(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        // A token-authenticated request makes the Authenticate middleware
        // re-point the process-wide default guard at sanctum
        // (AuthManager::shouldUse). The login endpoint must not depend on
        // that ambient default, or it breaks inside any long-running worker
        // (Octane, persistent servers) once another request has been
        // token-authenticated — the "RequestGuard::once does not exist" bug.
        $token = $user->createToken('probe')->plainTextToken;
        $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer {$token}"])
            ->assertOk();

        $this->login($user->email, 'secret123')->assertOk();
    }
}
