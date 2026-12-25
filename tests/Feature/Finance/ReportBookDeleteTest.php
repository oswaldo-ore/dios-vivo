<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

/**
 * R05 — report.delete.book: soft delete, signed balance reversal,
 *        missing record and rollback.
 */
uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->user = $this->createAdminUser();

    [$incomeParent, $expenseParent] = $this->seedParentCategories();
    $this->incomeChild = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);
    $this->expenseParent = $expenseParent;
    Business::create(['saldo_total' => 1000]);
});

test('delete income book soft deletes', function (): void {
    $book = Book::create([
        'date'        => '2024-01-10',
        'debe'        => 0,
        'haber'       => 500,
        'saldo'       => 500,
        'type'        => 'ingreso',
        'description' => 'Test income',
        'category_id' => $this->incomeChild->id,
        'user_id'     => $this->user->id,
    ]);

    $this->actingAs($this->user)->delete("/admin/report/delete/{$book->id}")
        ->assertOk()
        ->assertJsonPath('codigo', 0);

    $this->assertSoftDeleted('books', ['id' => $book->id]);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 500]);
});

test('delete expense book restores its signed balance', function (): void {
    $category = Category::create(['name' => 'Servicios', 'category_id' => $this->expenseParent->id]);
    Business::first()->update(['saldo_total' => 500]);
    $book = Book::create([
        'date' => '2024-01-10',
        'debe' => 200,
        'haber' => 0,
        'saldo' => 200,
        'type' => 'egreso',
        'description' => 'Test expense',
        'category_id' => $category->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)->delete("/admin/report/delete/{$book->id}")
        ->assertOk()
        ->assertJsonPath('codigo', 0);

    $this->assertSoftDeleted('books', ['id' => $book->id]);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 700]);
});

test('failed delete rolls back soft delete and balance reversal', function (): void {
    $book = Book::create([
        'date' => '2024-01-10',
        'debe' => 0,
        'haber' => 500,
        'saldo' => 500,
        'type' => 'ingreso',
        'description' => 'Rollback fixture',
        'category_id' => $this->incomeChild->id,
        'user_id' => $this->user->id,
    ]);

    $eventName = 'eloquent.deleted: '.Book::class;
    $dispatcher = Book::getEventDispatcher();
    $dispatcher->listen($eventName, static function (): void {
        throw new \RuntimeException('Synthetic failure after soft delete');
    });
    Log::spy();

    try {
        $this->actingAs($this->user)->delete("/admin/report/delete/{$book->id}")
            ->assertOk()
            ->assertExactJson(['codigo' => 1, 'message' => 'No se pudo eliminar el registro.', 'data' => '']);
    } finally {
        $dispatcher->forget($eventName);
    }

    Log::shouldHaveReceived('warning')
        ->with('report.book_delete_failed', ['exception_class' => \RuntimeException::class])
        ->once();
    $this->assertDatabaseHas('books', ['id' => $book->id, 'deleted_at' => null]);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 1000]);
});

test('delete missing book returns 404', function (): void {
    $this->actingAs($this->user)->delete('/admin/report/delete/99999')
        ->assertStatus(404);
});

test('guest cannot delete book', function (): void {
    $book = Book::create([
        'date'        => '2024-01-10',
        'debe'        => 0,
        'haber'       => 100,
        'saldo'       => 100,
        'type'        => 'ingreso',
        'description' => 'Test',
        'category_id' => $this->incomeChild->id,
        'user_id'     => $this->user->id,
    ]);

    $this->delete("/admin/report/delete/{$book->id}")
        ->assertRedirect('/admin/login');
    $this->assertDatabaseHas('books', ['id' => $book->id, 'deleted_at' => null]);
});
