<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R06 — Category CRUD, state/delete, parent IDs 1/2, related books and balance.
 */
class CategoryTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private User $user;
    private Category $incomeParent;
    private Category $expenseParent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->user = $this->createAdminUser();

        $this->incomeParent  = Category::create(['name' => 'ingreso']);
        $this->expenseParent = Category::create(['name' => 'egreso']);
        Business::create(['saldo_total' => 0]);
    }

    public function test_category_index_loads(): void
    {
        $this->actingAs($this->user)->get('/admin/category')->assertStatus(200);
    }

    public function test_create_child_category_under_income(): void
    {
        $this->actingAs($this->user)->post('/admin/category', [
            'name'        => 'Diezmos',
            'category_id' => $this->incomeParent->id,
        ])->assertRedirect('/admin/category');

        $this->assertDatabaseHas('categories', ['name' => 'diezmos', 'category_id' => $this->incomeParent->id]);
    }

    public function test_update_category_name(): void
    {
        $category = Category::create(['name' => 'Old Name', 'category_id' => $this->incomeParent->id]);

        $this->actingAs($this->user)->put("/admin/category/{$category->id}", [
            'name'        => 'New Name',
            'category_id' => $this->incomeParent->id,
        ])->assertRedirect('/admin/category');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'new name']);
    }

    public function test_change_state_toggles_is_enabled(): void
    {
        $category = Category::create(['name' => 'Toggle Cat', 'category_id' => $this->incomeParent->id, 'is_enabled' => true]);

        $this->actingAs($this->user)->get("/admin/category/{$category->id}/changeState")->assertStatus(200);
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_enabled' => false]);
    }

    public function test_delete_income_category_decreases_saldo(): void
    {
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
    }

    public function test_delete_expense_category_increases_saldo(): void
    {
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
    }

    public function test_guest_cannot_access_categories(): void
    {
        $this->get('/admin/category')->assertRedirect('/admin/login');
    }
}
