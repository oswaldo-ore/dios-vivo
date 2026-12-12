<?php

declare(strict_types=1);

namespace Tests\Feature\Routing;

use App\Models\Business;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R15 — Route/middleware contracts, Blade render, scheduler registration.
 */
class RouteContractTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->user = $this->createAdminUser();
        Business::create(['name' => 'Test Church', 'saldo_total' => 0]);
    }

    /** @dataProvider guestRedirectRoutes */
    public function test_protected_routes_redirect_guests(string $method, string $uri): void
    {
        $this->$method($uri)->assertRedirect('/admin/login');
    }

    public static function guestRedirectRoutes(): array
    {
        return [
            ['get', '/admin'],
            ['get', '/admin/book'],
            ['get', '/admin/category'],
            ['get', '/admin/users/'],
            ['get', '/admin/close-box/'],
            ['get', '/admin/monthly-box/'],
            ['get', '/admin/report'],
        ];
    }

    public function test_login_page_is_publicly_accessible(): void
    {
        $this->get('/admin/login')->assertStatus(200);
    }

    public function test_root_redirects_to_admin(): void
    {
        $this->get('/')->assertRedirect('admin/');
    }

    public function test_business_index_loads_with_fake_whatsapp(): void
    {
        Http::fake(['https://whatsapp.test/*' => Http::response(json_encode(['message' => 'session_not_connected']), 200, ['Content-Type' => 'application/json'])]);

        $this->actingAs($this->user)->get('/admin/business')->assertStatus(200);
    }

    public function test_category_index_renders_blade_view(): void
    {
        Category::create(['name' => 'ingreso']);
        Category::create(['name' => 'egreso']);

        $this->actingAs($this->user)->get('/admin/category')
            ->assertStatus(200)
            ->assertViewIs('admin.category.index');
    }

    public function test_book_index_renders_blade_view(): void
    {
        Category::create(['name' => 'ingreso']);
        Category::create(['name' => 'egreso']);

        $this->actingAs($this->user)->get('/admin/book')
            ->assertStatus(200)
            ->assertViewIs('admin.book.index');
    }

    public function test_scheduler_registers_reportpublic_disabled_command(): void
    {
        $schedule = app(\Illuminate\Console\Scheduling\Schedule::class);
        $events   = collect($schedule->events());

        $found = $events->contains(
            fn($e) => isset($e->command) && str_contains((string) $e->command, 'reportpublic:disabled')
        );

        $this->assertTrue($found, 'Scheduler should have reportpublic:disabled registered');
    }
}
