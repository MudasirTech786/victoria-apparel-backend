<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_is_repeatable_and_hashes_the_password(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, User::query()->where('email', 'admin@admin.com')->count());
        $this->assertTrue(Hash::check('password@123', User::query()->where('email', 'admin@admin.com')->firstOrFail()->password));
    }

    public function test_login_validates_and_starts_a_session_for_the_admin(): void
    {
        $this->seed();

        $this->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', ['email' => 'admin@admin.com', 'password' => 'password@123', 'remember' => false])
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@admin.com');

        $this->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/user')->assertOk()->assertJsonPath('user.name', 'Victoria Apparel Admin');
    }

    public function test_remember_me_issues_a_persistent_httponly_cookie(): void
    {
        $this->seed();

        $response = $this->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', ['email' => 'admin@admin.com', 'password' => 'password@123', 'remember' => true])
            ->assertOk();

        $recaller = $response->getCookie(Auth::guard('web')->getRecallerName(), false);
        $session = $response->getCookie(config('session.cookie'), false);

        $this->assertNotNull($recaller);
        $this->assertTrue($recaller->isHttpOnly());
        $this->assertSame('lax', $recaller->getSameSite());
        $this->assertGreaterThan(now()->timestamp + (365 * 24 * 60 * 60), $recaller->getExpiresTime());
        $this->assertNotNull($session);
        $this->assertSame(0, $session->getExpiresTime(), 'The ordinary session cookie should expire when the browser closes.');
        $this->assertNotEmpty(User::query()->where('email', 'admin@admin.com')->firstOrFail()->remember_token);
    }

    public function test_remember_cookie_reauthenticates_without_the_session_cookie(): void
    {
        $this->seed();

        $login = $this->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', ['email' => 'admin@admin.com', 'password' => 'password@123', 'remember' => true])
            ->assertOk();
        $recallerName = Auth::guard('web')->getRecallerName();
        $recallerValue = $login->getCookie($recallerName)->getValue();

        Auth::forgetGuards();

        $this->withCookie(config('session.cookie'), '')
            ->withCookie($recallerName, $recallerValue)
            ->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@admin.com');
    }

    public function test_login_without_remember_me_uses_a_browser_session_cookie_only(): void
    {
        $this->seed();

        $response = $this->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', ['email' => 'admin@admin.com', 'password' => 'password@123', 'remember' => false])
            ->assertOk();

        $this->assertNotNull($response->getCookie(config('session.cookie'), false));
        $this->assertSame(0, $response->getCookie(config('session.cookie'), false)->getExpiresTime());
        $this->assertNull($response->getCookie(Auth::guard('web')->getRecallerName(), false));
        $this->assertNull(User::query()->where('email', 'admin@admin.com')->firstOrFail()->remember_token);
    }

    public function test_invalid_login_returns_a_useful_validation_error(): void
    {
        $this->seed();

        $this->postJson('/api/login', ['email' => 'admin@admin.com', 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_logout_expires_the_remember_cookie_and_protected_user_endpoint(): void
    {
        $this->seed();

        $login = $this->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/login', ['email' => 'admin@admin.com', 'password' => 'password@123', 'remember' => true])
            ->assertOk();

        $recallerName = Auth::guard('web')->getRecallerName();
        $recallerValue = $login->getCookie($recallerName)->getValue();
        $rememberTokenBeforeLogout = User::query()->where('email', 'admin@admin.com')->firstOrFail()->remember_token;
        Auth::forgetGuards();

        $this->withCookie($recallerName, $recallerValue)
            ->withCookie(config('session.cookie'), '')
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertNotSame($rememberTokenBeforeLogout, User::query()->where('email', 'admin@admin.com')->firstOrFail()->remember_token);

        Auth::forgetGuards();
        $this->withCookie($recallerName, '')
            ->withCookie(config('session.cookie'), '')
            ->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/user')->assertUnauthorized();
    }

    public function test_protected_user_endpoint_rejects_a_guest(): void
    {
        $this->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/user')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }
}
