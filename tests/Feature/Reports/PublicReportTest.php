<?php

declare(strict_types=1);

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

// R12 — Public report visibility, date range and expiry.
uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function () {
    $this->seedRoles();
    $this->user = $this->createAdminUser();

    [$incomeParent] = $this->seedParentCategories();
    $this->incomeChild = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);
});

it('redirects when the public report is disabled', function () {
    Business::create(['name' => 'Test Church', 'show_report_public' => false, 'saldo_total' => 0]);

    $this->get('/reporte/')->assertRedirect('admin');
});

it('renders the enabled public report', function () {
    Book::create([
        'date' => '2024-01-05',
        'debe' => 0,
        'haber' => 100,
        'saldo' => 100,
        'type' => 'ingreso',
        'description' => 'Test',
        'category_id' => $this->incomeChild->id,
        'user_id' => $this->user->id,
    ]);

    Business::create([
        'name' => 'Test Church',
        'show_report_public' => true,
        'start_date_report_public' => '2024-01-01',
        'end_date_report_public' => '2024-01-31',
        'saldo_total' => 100,
    ]);

    $this->get('/reporte/')
        ->assertStatus(200)
        ->assertSee('Test Church')
        ->assertSee('100');
});

it('clears the public report flag', function () {
    Business::create(['name' => 'Test Church', 'show_report_public' => true, 'saldo_total' => 0]);

    $this->actingAs($this->user)->post('/admin/business/clear/report/public')
        ->assertStatus(200);

    $this->assertDatabaseHas('businesses', ['show_report_public' => false]);
});

it('runs the public report expiry command successfully', function () {
    $expired = Business::create([
        'name' => 'Expired Church',
        'show_report_public' => true,
        'date_close_show' => now()->subDay()->format('Y-m-d'),
        'saldo_total' => 0,
    ]);

    $this->artisan('reportpublic:disabled')->assertExitCode(0);

    // The legacy command treats every date other than today as expired.
    $this->assertDatabaseHas('businesses', [
        'id' => $expired->id,
        'show_report_public' => 0,
        'start_date_report_public' => null,
        'end_date_report_public' => null,
    ]);
});
