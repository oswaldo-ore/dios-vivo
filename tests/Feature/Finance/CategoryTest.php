<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

/**
 * R06 — Category CRUD, state/delete, parent IDs 1/2, related books and balance.
 */
uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->user = $this->createAdminUser();

    [$this->incomeParent, $this->expenseParent] = $this->seedParentCategories();
    Business::create(['saldo_total' => 0]);
});

test('category index loads', function (): void {
    $this->actingAs($this->user)->get('/admin/category')->assertStatus(200);
});

test('create child category under income', function (): void {
    $this->actingAs($this->user)->post('/admin/category', [
        'name'        => 'Diezmos',
        'category_id' => $this->incomeParent->id,
    ])->assertRedirect('/admin/category');

    $this->assertDatabaseHas('categories', ['name' => 'diezmos', 'category_id' => $this->incomeParent->id]);
});

test('update category name', function (): void {
    $category = Category::create(['name' => 'Old Name', 'category_id' => $this->incomeParent->id]);

    $this->actingAs($this->user)->put("/admin/category/{$category->id}", [
        'name'        => 'New Name',
        'category_id' => $this->incomeParent->id,
    ])->assertRedirect('/admin/category');

    $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'new name']);
});

test('change state toggles is enabled', function (): void {
    $category = Category::create(['name' => 'Toggle Cat', 'category_id' => $this->incomeParent->id, 'is_enabled' => true]);

    $this->actingAs($this->user)->get("/admin/category/{$category->id}/changeState")->assertStatus(200);
    $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_enabled' => false]);
});

test('delete income category decreases saldo', function (): void {
    $category = Category::create(['name' => 'To Delete', 'category_id' => $this->incomeParent->id]);
    Business::first()->update(['saldo_total' => 500]);

    $book = Book::create([
        'date'        => '2024-01-01',
        'debe'        => 0,
        'haber'       => 500,
        'saldo'       => 500,
        'type'        => 'ingreso',
        'description' => 'Test book',
        'category_id' => $category->id,
        'user_id'     => $this->user->id,
    ]);

    $this->actingAs($this->user)->delete("/admin/category/{$category->id}")
        ->assertRedirect('/admin/category');

    $this->assertSoftDeleted('categories', ['id' => $category->id]);
    $this->assertSoftDeleted('books', ['id' => $book->id]);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 0]);
});

test('delete expense category increases saldo', function (): void {
    $category = Category::create(['name' => 'Expense Cat', 'category_id' => $this->expenseParent->id]);
    Business::first()->update(['saldo_total' => 100]);

    Book::create([
        'date'        => '2024-01-01',
        'debe'        => 200,
        'haber'       => 0,
        'saldo'       => 200,
        'type'        => 'egreso',
        'description' => 'Expense book',
        'category_id' => $category->id,
        'user_id'     => $this->user->id,
    ]);

    $this->actingAs($this->user)->delete("/admin/category/{$category->id}");
    $this->assertDatabaseHas('businesses', ['saldo_total' => 300]);
});

test('guest cannot access categories', function (): void {
    $this->get('/admin/category')->assertRedirect('/admin/login');
});
