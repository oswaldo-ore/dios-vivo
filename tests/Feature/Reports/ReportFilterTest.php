<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\CloseBox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

/**
 * R09 — Daily v1/v2 filters, parent categories, soft deletes, empty results, decimal totals.
 * R10 — Annual grouping, dashboard statistics.
 */
uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->user = $this->createAdminUser();

    [$incomeParent, $expenseParent] = $this->seedParentCategories();
    $this->incomeParent = $incomeParent;
    $this->incomeChild  = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);
    $this->expenseChild = Category::create(['name' => 'Servicios', 'category_id' => $expenseParent->id]);
    Business::create(['saldo_total' => 0]);

    $this->createBook = function (string $date, string $type, float $amount, ?int $catId = null): Book {
        $isIncome = $type === 'ingreso';
        return Book::create([
            'date'        => $date,
            'debe'        => $isIncome ? 0 : $amount,
            'haber'       => $isIncome ? $amount : 0,
            'saldo'       => $amount,
            'type'        => $type,
            'description' => "Test {$type}",
            'category_id' => $catId ?? ($isIncome ? $this->incomeChild->id : $this->expenseChild->id),
            'user_id'     => $this->user->id,
        ]);
    };
});

test('get book range v1 returns books in date range', function (): void {
    $inside = ($this->createBook)('2024-01-05', 'ingreso', 100.25);
    ($this->createBook)('2024-02-10', 'ingreso', 200);

    $response = $this->actingAs($this->user)
        ->getJson('/admin/report/range?date_start=2024-01-01&date_end=2024-01-31&category_id=0');

    $response->assertStatus(200)->assertJsonStructure(['books', 'message']);
    $this->assertCount(1, $response->json('books'));
    $response->assertJsonPath('books.0.id', $inside->id)
        ->assertJsonPath('books.0.haber', 100.25);
});

test('get book range v2 returns data', function (): void {
    $book = ($this->createBook)('2024-01-05', 'ingreso', 100.35);

    $this->actingAs($this->user)
        ->getJson('/admin/report/range/v2?date_start=2024-01-01&date_end=2024-01-31&category_id=0')
        ->assertStatus(200)
        ->assertJsonStructure(['books', 'message'])
        ->assertJsonPath('books.0.id', $book->id)
        ->assertJsonPath('books.0.haber', 100.35);
});

test('filter by income parent includes children', function (): void {
    ($this->createBook)('2024-01-05', 'ingreso', 300, $this->incomeChild->id);
    ($this->createBook)('2024-01-05', 'egreso', 100, $this->expenseChild->id);

    $response = $this->actingAs($this->user)
        ->getJson("/admin/report/range?date_start=2024-01-01&date_end=2024-01-31&category_id={$this->incomeParent->id}");

    $response->assertStatus(200);
    $this->assertCount(1, $response->json('books'));
});

test('soft deleted books excluded from range', function (): void {
    $book = ($this->createBook)('2024-01-05', 'ingreso', 100);
    $book->delete();

    $response = $this->actingAs($this->user)
        ->getJson('/admin/report/range?date_start=2024-01-01&date_end=2024-01-31&category_id=0');

    $response->assertStatus(200);
    $this->assertEmpty($response->json('books'));
});

test('empty range returns empty result', function (): void {
    $response = $this->actingAs($this->user)
        ->getJson('/admin/report/range?date_start=2020-01-01&date_end=2020-01-31&category_id=0');

    $response->assertStatus(200);
    $this->assertEmpty($response->json('books'));
});

test('yearly report index loads', function (): void {
    $this->actingAs($this->user)->get('/admin/report/yearly')->assertStatus(200);
});

test('yearly report by year returns response', function (): void {
    ($this->createBook)('2023-03-01', 'ingreso', 200.50);
    ($this->createBook)('2024-03-01', 'ingreso', 1000);
    ($this->createBook)('2024-09-12', 'egreso', 75.25);
    CloseBox::create([
        'year' => 2023, 'total_haber' => 200.50, 'total_debe' => 0,
        'total_saldo' => 200.50, 'description' => 'Prior year close',
    ]);

    $response = $this->actingAs($this->user)
        ->getJson('/admin/report/yearly/year?year=2024&category_id=0&show_category=0&previous_management=1')
        ->assertStatus(200)
        ->assertJsonPath('codigo', 1);
    expect($response->json('books'))->toHaveCount(2);
    expect(collect($response->json('books'))->sum('haber_saldo'))->toBe(1000.0)
        ->and(collect($response->json('books'))->sum('debe_saldo'))->toBe(75.25);
    expect($response->json('view'))->toContain('GESTION 2023')
        ->and($response->json('view'))->toContain('200,50')
        ->and($response->json('view'))->toContain('1.000,00')
        ->and($response->json('view'))->toContain('75,25');
});

test('dashboard index loads', function (): void {
    $this->actingAs($this->user)->get('/admin')->assertStatus(200);
});

test('guest cannot access reports', function (): void {
    $this->get('/admin/report')->assertRedirect('/admin/login');
});
