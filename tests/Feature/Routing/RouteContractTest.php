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
        ->assertSee("url:\"".route('book.store')."\"", false)
        ->assertSee('type:"POST"', false)
        ->assertSee('books:JSON.stringify(libroDiario)', false)
        ->assertSee('date: date.value', false)
        ->assertSee('category_id: category.value', false)
        ->assertSee('type: tipo.value', false)
        ->assertSee('description: description.value', false)
        ->assertSee('amount: amount.value', false);
});

test('scheduler registers reportpublic disabled command', function (): void {
    $schedule = app(\Illuminate\Console\Scheduling\Schedule::class);
    $events   = collect($schedule->events());

    $found = $events->contains(
        fn($e) => isset($e->command) && str_contains((string) $e->command, 'reportpublic:disabled')
    );

    $this->assertTrue($found, 'Scheduler should have reportpublic:disabled registered');
});
