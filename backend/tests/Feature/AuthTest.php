<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Auth API: register, login, logout, me (Sanctum bearer tokens).
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery';

    public function test_register_returns_a_working_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Ana',
            'email' => '  Ana@Example.COM ',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertCreated()
            ->assertJsonPath('data.user.email', 'ana@example.com')   // normalized
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email'], 'token']]);

        $this->assertStringNotContainsString('password', $response->getContent());
        $this->assertTrue(Hash::check(self::PASSWORD, User::first()->password), 'Password must be stored hashed.');

        $this->withToken($response->json('data.token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'ana@example.com');
    }

    public function test_register_validation(): void
    {
        $this->user();

        // Same email in different case = duplicate.
        $this->postJson('/api/auth/register', ['name' => 'X', 'email' => 'BUYER@example.com', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/auth/register', ['name' => 'X', 'email' => 'new@example.com', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/auth/register', ['name' => 'X', 'email' => 'new@example.com', 'password' => self::PASSWORD, 'password_confirmation' => 'different-password'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/auth/register', ['name' => '', 'email' => 'not-an-email', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_login_returns_a_token(): void
    {
        $this->user();

        $this->postJson('/api/auth/login', ['email' => 'Buyer@Example.com', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.user.email', 'buyer@example.com')
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_wrong_password_and_unknown_email_get_the_same_answer(): void
    {
        $this->user();

        $wrongPassword = $this->postJson('/api/auth/login', ['email' => 'buyer@example.com', 'password' => 'wrong-password']);
        $unknownEmail = $this->postJson('/api/auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password']);

        $wrongPassword->assertUnprocessable()->assertJsonPath('errors.email.0', 'Invalid email or password.');
        $unknownEmail->assertUnprocessable();
        $this->assertSame($wrongPassword->json(), $unknownEmail->json(), 'The response must not reveal whether the email exists.');
    }

    public function test_login_is_rate_limited(): void
    {
        $this->user();

        foreach (range(1, 5) as $_) {
            $this->postJson('/api/auth/login', ['email' => 'buyer@example.com', 'password' => 'wrong-password'])->assertUnprocessable();
        }
        // 6th attempt within a minute is refused, even with the right password.
        $this->postJson('/api/auth/login', ['email' => 'buyer@example.com', 'password' => self::PASSWORD])->assertTooManyRequests();
    }

    public function test_protected_routes_require_a_valid_token(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->withToken('1|not-a-real-token')->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_logout_revokes_the_token_on_the_server(): void
    {
        $token = $this->user()->createToken('web')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();

        // Laravel caches the authenticated user between requests inside one
        // test; forget it so the next request really checks the token again.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_tokens_expire_after_seven_days(): void
    {
        $token = $this->user()->createToken('web')->plainTextToken;

        $this->travel(6)->days();
        $this->withToken($token)->getJson('/api/auth/me')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->travel(2)->days();   // 8 days in total
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_demo_account_is_only_created_when_configured(): void
    {
        config(['demo.user_password' => null]);
        $this->seed(DemoUserSeeder::class);
        $this->assertDatabaseCount('users', 0);

        config(['demo.user_email' => 'demo@example.com', 'demo.user_password' => 'demo-password-123']);
        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);   // idempotent
        $this->assertDatabaseCount('users', 1);

        $this->postJson('/api/auth/login', ['email' => 'demo@example.com', 'password' => 'demo-password-123'])->assertOk();
    }

    public function test_the_login_page_can_show_the_demo_account_only_when_configured(): void
    {
        config(['demo.user_password' => null]);
        $this->getJson('/api/auth/demo-account')->assertNotFound();

        config(['demo.user_email' => 'demo@example.com', 'demo.user_password' => 'demo-password-123']);
        $this->getJson('/api/auth/demo-account')
            ->assertOk()
            ->assertExactJson(['data' => ['email' => 'demo@example.com', 'password' => 'demo-password-123']]);
    }

    private function user(): User
    {
        return User::create(['name' => 'Buyer', 'email' => 'buyer@example.com', 'password' => self::PASSWORD]);
    }
}
