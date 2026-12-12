<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\CloseBox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

/**
 * R08 — Annual totals, duplicate/empty year, prior balance.
 */
uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->user = $this->createAdminUser();

    [$incomeParent] = $this->seedParentCategories();
    $this->incomeChild = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);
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
            'category_id' => $this->incomeChild->id,
            'user_id'     => $this->user->id,
        ]);
    };

    $this->closeYear = function (int $year) {
        return $this->actingAs($this->user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/admin/close-box/close/', ['year' => $year]);
    };
});

test('annual close index loads', function (): void {
    $this->actingAs($this->user)->get('/admin/close-box/')->assertStatus(200);
});

test('close year creates close box record', function (): void {
    ($this->createBook)('2023-06-01', 'ingreso', 1500);
    ($this->createBook)('2023-11-01', 'egreso', 300);

    $data = ($this->closeYear)(2023)->assertStatus(200)->json();
    $this->assertEquals(1, $data['codigo']);

    $closeBox = CloseBox::where('year', 2023)->first();
    $this->assertNotNull($closeBox);
    $this->assertEquals(1500, $closeBox->total_haber);
    $this->assertEquals(300, $closeBox->total_debe);
    $this->assertEquals(1200, $closeBox->total_saldo);
});

test('duplicate year closure rejected', function (): void {
    ($this->createBook)('2023-06-01', 'ingreso', 500);
    ($this->closeYear)(2023);

    $data = ($this->closeYear)(2023)->json();
    $this->assertEquals(0, $data['codigo']);
    $this->assertDatabaseCount('close_boxes', 1);
});

test('year with no books does not persist an annual closure or change balance', function (): void {
    $response = ($this->closeYear)(2025);

    $this->assertDatabaseCount('close_boxes', 0);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 0]);
    // The legacy empty-year aggregate fails before persistence; avoid pinning its error wording.
    $this->assertNotEquals(1, $response->json('codigo'));
});

test('guest cannot perform annual closure', function (): void {
    $this->post('/admin/close-box/close/', ['year' => 2023])
        ->assertRedirect('/admin/login');
});
