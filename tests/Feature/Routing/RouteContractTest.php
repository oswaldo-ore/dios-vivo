<?php

declare(strict_types=1);

namespace Tests\Feature\Routing;

use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

/**
 * R15 — Route/middleware contracts, Blade render, scheduler registration.
 */
uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->user = $this->createAdminUser();
    Business::create(['name' => 'Test Church', 'saldo_total' => 0]);
});

test('protected routes redirect guests', function (string $method, string $uri): void {
    $this->$method($uri)->assertRedirect('/admin/login');
})->with([
    ['get', '/admin'],
    ['get', '/admin/book'],
    ['get', '/admin/category'],
    ['get', '/admin/users/'],
    ['get', '/admin/close-box/'],
    ['get', '/admin/monthly-box/'],
    ['get', '/admin/report'],
]);

test('business index loads with fake whatsapp', function (): void {
    Business::firstOrFail()->update(['whatsapp_instance' => 'TST_INST01']);
    Http::fake([
        'https://whatsapp.test/session/status/TST_INST01' => Http::response(['message' => 'session_not_connected']),
    ]);

    $previousDirectory = getcwd();
    try {
        chdir(public_path());
        $this->actingAs($this->user)->get('/admin/business')
            ->assertStatus(200)
            ->assertViewIs('admin.business.index')
            ->assertSee('TST_INST01');
    } finally {
        chdir($previousDirectory);
    }
});

test('category index renders blade view', function (): void {
    $this->seedParentCategories();

    $this->actingAs($this->user)->get('/admin/category')
        ->assertStatus(200)
        ->assertViewIs('admin.category.index');
});

test('book index renders blade view', function (): void {
    $this->seedParentCategories();

    $this->actingAs($this->user)->get('/admin/book')
        ->assertStatus(200)
        ->assertViewIs('admin.book.index')
        ->assertSee('Registrar Ingreso - Egreso')
        ->assertSee('id="form-book"', false)
        ->assertSee('id="date"', false)
        ->assertSee('id="category"', false)
        ->assertSee('id="type"', false)
        ->assertSee('id="description"', false)
        ->assertSee('id="amount"', false)
        ->assertSee('id="cuerpo"', false)
        ->assertSee('id="guardar"', false)
        ->assertSee('id="book-idempotency-key"', false)
        ->assertSee('js/money-input.js', false)
        ->assertSee('data-money-scale="2"', false)
        ->assertSee('data-money-scale="6"', false)
        ->assertSee("url:\"".route('book.store')."\"", false)
        ->assertSee('type:"POST"', false)
        ->assertSee("contentType: 'application/json'", false)
        ->assertSee("'X-CSRF-TOKEN':", false)
        ->assertSee('data: JSON.stringify(payload)', false);
});

test('transfer renders the same monetary formatter without changing its form route', function (): void {
    $this->seedParentCategories();

    $this->actingAs($this->user)->get('/admin/transfer')
        ->assertOk()
        ->assertViewIs('admin.transfermoney.index')
        ->assertSee(route('transfer.save'), false)
        ->assertSee('id="form_transfer_update"', false)
        ->assertSee('js/money-input.js', false)
        ->assertSee('data-money-scale="2"', false);
});

test('scheduler registers reportpublic disabled command', function (): void {
    $schedule = app(\Illuminate\Console\Scheduling\Schedule::class);
    $events   = collect($schedule->events());

    $found = $events->contains(
        fn($e) => isset($e->command) && str_contains((string) $e->command, 'reportpublic:disabled')
    );

    $this->assertTrue($found, 'Scheduler should have reportpublic:disabled registered');
});
