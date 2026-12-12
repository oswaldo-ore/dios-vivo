<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R01 — Authentication and authorization characterization.
 * Login uses `ci` field (see LoginController::username()).
 * Error key is `ci` (not `email`).
 * Credentials include is_enabled=1 filter.
 */
class AuthenticationTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->admin = $this->createAdminUser('admin@test.local', '12345');
    }

    public function test_login_page_loads(): void
    {
        $this->get('/admin/login')->assertStatus(200);
    }

    public function test_valid_credentials_redirect_after_login(): void
    {
        $response = $this->post('/admin/login', [
            'ci'       => '12345',
            'password' => 'password',
        ]);
        // Should redirect to HOME = /admin
        $response->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_invalid_password_returns_validation_error_on_ci_key(): void
    {
        $response = $this->post('/admin/login', [
            'ci'       => '12345',
            'password' => 'wrongpassword',
        ]);
        $response->assertRedirect();
        $response->assertSessionHasErrors('ci');
        $this->assertGuest();
    }

    public function test_unknown_ci_returns_validation_error(): void
    {
        $response = $this->post('/admin/login', [
            'ci'       => '99999',
            'password' => 'password',
        ]);
        $response->assertRedirect();
        $response->assertSessionHasErrors('ci');
        $this->assertGuest();
    }

    public function test_guest_accessing_dashboard_redirects_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_guest_accessing_book_index_redirects_to_login(): void
    {
        $this->get('/admin/book')->assertRedirect('/admin/login');
    }

    public function test_guest_accessing_category_redirects_to_login(): void
    {
        $this->get('/admin/category')->assertRedirect('/admin/login');
    }

    public function test_logout_clears_session(): void
    {
        $this->actingAs($this->admin)->post('/admin/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_sanctum_user_endpoint_requires_auth(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
    }

    public function test_sanctum_user_endpoint_returns_authenticated_user(): void
    {
        $token = $this->admin->createToken('test')->plainTextToken;
        $this->withToken($token)->getJson('/api/user')
            ->assertStatus(200)
            ->assertJsonFragment(['email' => 'admin@test.local']);
    }
}
