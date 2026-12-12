<?php

declare(strict_types=1);

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\MonthlyClosure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

// R11 — PDF downloads.
uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function () {
    $this->seedRoles();
    $this->user = $this->createAdminUser();

    [$incomeParent] = $this->seedParentCategories();
    $this->incomeChild = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);

    Business::create(['name' => 'test church', 'saldo_total' => 0]);
    $this->assertTrue(File::exists(public_path('assets/media/dios_vivo_fondo_blanco.jpg')));
    $this->assertTrue(File::exists(public_path('assets/media/dios_vivo_fondo_blanco.jpeg')));
});

$createBook = function (float $amount): void {
    Book::create([
        'date' => '2024-01-05',
        'debe' => 0,
        'haber' => $amount,
        'saldo' => $amount,
        'type' => 'ingreso',
        'description' => 'Test',
        'category_id' => $this->incomeChild->id,
        'user_id' => $this->user->id,
    ]);
};

it('returns a PDF for the daily book report', function () use ($createBook) {
    $createBook->call($this, 500);

    $response = $this->actingAs($this->user)
        ->get('/admin/download-libro-pdf?date_reporte=2024-01-01 a 2024-01-31&category_report=0');

    $response->assertStatus(200)
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('content-disposition', 'inline; filename="Reporte-2024-01-01_2024-01-31_Test Church.pdf"');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
    expect($response->getContent())->toContain('/Subtype /Image');
});

it('returns a PDF for the monthly closure', function () use ($createBook) {
    $createBook->call($this, 1000);

    $closure = MonthlyClosure::create([
        'total_haber' => 1000,
        'total_debe' => 0,
        'total_debe_haber' => 1000,
        'total_anterior' => 0,
        'total_cierre' => 1000,
        'description' => 'Test closure',
        'start_date' => '2024-01-01',
        'end_date' => '2024-01-31',
    ]);

    $response = $this->actingAs($this->user)
        ->get("/admin/close-monthly-box/report/pdf?monthly_id={$closure->id}&category_id=0");

    $response->assertStatus(200)
        ->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
    expect($response->getContent())->toContain('/Subtype /Image');
});

it('returns a PDF for the yearly report with a year-specific filename', function () {
    Book::create([
        'date' => '2024-01-05', 'debe' => 0, 'haber' => 1000, 'saldo' => 1000,
        'type' => 'ingreso', 'description' => 'Test', 'category_id' => $this->incomeChild->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)
        ->getJson('/admin/report/yearly/year?year=2024&category_id=0&show_category=0&previous_management=0&imprimir=1');

    $response->assertStatus(200)
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('content-disposition', 'inline; filename="Reporte-GESTION -2024_Test Church.pdf"');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
    expect($response->getContent())->toContain('/Subtype /Image');
});

it('returns 404 for a missing monthly closure', function () {
    $this->actingAs($this->user)
        ->get('/admin/close-monthly-box/report/pdf?monthly_id=99999&category_id=0')
        ->assertStatus(404);
});

it('redirects guests away from the PDF download', function () {
    $this->get('/admin/download-libro-pdf?date_start=2024-01-01&date_end=2024-01-31&category_id=0')
        ->assertRedirect('/admin/login');
});
