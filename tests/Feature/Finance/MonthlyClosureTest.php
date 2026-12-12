<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\MonthlyClosure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

/**
 * R07 — Monthly first/consecutive closures, prior balance,
 *        invalid/overlapping/empty ranges.
 */
uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->user = $this->createAdminUser();

    [$incomeParent, $expenseParent] = $this->seedParentCategories();
    $this->incomeChild  = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);
    $this->expenseChild = Category::create(['name' => 'Servicios', 'category_id' => $expenseParent->id]);
    Business::create(['saldo_total' => 0]);

    $this->createBook = function (string $date, string $type, float $amount): void {
        $isIncome = $type === 'ingreso';
        Book::create([
            'date'        => $date,
            'debe'        => $isIncome ? 0 : $amount,
            'haber'       => $isIncome ? $amount : 0,
            'saldo'       => $amount,
            'type'        => $type,
            'description' => "Test {$type}",
            'category_id' => $isIncome ? $this->incomeChild->id : $this->expenseChild->id,
            'user_id'     => $this->user->id,
        ]);
    };

    $this->closeRange = function (string $start, string $end) {
        return $this->actingAs($this->user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/admin/close-monthly-box/close', ['date_start' => $start, 'date_end' => $end]);
    };
});

test('monthly closure index loads', function (): void {
    // Create a book so lastRecordedDate() returns non-null (pre-existing Blade requirement)
    ($this->createBook)('2024-01-05', 'ingreso', 100);
    $this->actingAs($this->user)->get('/admin/monthly-box/')->assertStatus(200);
});

test('first closure calculates correctly', function (): void {
    ($this->createBook)('2024-01-05', 'ingreso', 1000);
    ($this->createBook)('2024-01-15', 'egreso', 200);

    $response = ($this->closeRange)('2024-01-01', '2024-01-31');
    $data = $response->assertStatus(200)->json();
    $this->assertEquals(1, $data['codigo']);

    $closure = MonthlyClosure::first();
    $this->assertNotNull($closure);
    $this->assertEquals(1000, $closure->total_haber);
    $this->assertEquals(200, $closure->total_debe);
    $this->assertEquals(0, $closure->total_anterior);
    $this->assertEquals(800, $closure->total_cierre);
});

test('consecutive closure carries prior balance', function (): void {
    ($this->createBook)('2024-01-05', 'ingreso', 1000);
    ($this->closeRange)('2024-01-01', '2024-01-31');

    ($this->createBook)('2024-02-10', 'ingreso', 500);
    $response = ($this->closeRange)('2024-02-01', '2024-02-29');

    $data = $response->json();
    $this->assertEquals(1, $data['codigo']);

    $second = MonthlyClosure::orderBy('id', 'desc')->first();
    $this->assertEquals(1000, $second->total_anterior);
    $this->assertEquals(1500, $second->total_cierre);
});

test('overlapping range rejected', function (): void {
    ($this->createBook)('2024-01-05', 'ingreso', 100);
    ($this->closeRange)('2024-01-01', '2024-01-31');

    $response = ($this->closeRange)('2024-01-15', '2024-02-15');
    $this->assertEquals(0, $response->json('codigo'));
    $this->assertDatabaseCount('monthly_closure', 1);
});

test('invalid range end before start rejected', function (): void {
    $response = ($this->closeRange)('2024-03-31', '2024-03-01');
    $this->assertEquals(0, $response->json('codigo'));
});

test('empty range is rejected by the existing closure behavior', function (): void {
    $response = ($this->closeRange)('2024-04-01', '2024-04-30');

    $this->assertEquals(0, $response->json('codigo'));
    $this->assertDatabaseCount('monthly_closure', 0);
});

test('guest cannot perform monthly closure', function (): void {
    $this->post('/admin/close-monthly-box/close', ['date_start' => '2024-01-01', 'date_end' => '2024-01-31'])
        ->assertRedirect('/admin/login');
});
