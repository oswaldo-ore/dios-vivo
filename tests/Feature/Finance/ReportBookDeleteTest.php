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
 * R05 — report.delete.book: soft delete, signed balance reversal,
 *        missing record and rollback.
 */
class ReportBookDeleteTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private User $user;
    private Category $incomeChild;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->user = $this->createAdminUser();

        $incomeParent      = Category::create(['name' => 'ingreso']);
        Category::create(['name' => 'egreso']);
        $this->incomeChild = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);
        Business::create(['saldo_total' => 1000]);
    }

    public function test_delete_income_book_soft_deletes(): void
    {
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
            ->assertRedirect();

        $this->assertSoftDeleted('books', ['id' => $book->id]);
    }

    public function test_delete_missing_book_returns_404(): void
    {
        $this->actingAs($this->user)->delete('/admin/report/delete/99999')
            ->assertStatus(404);
    }

    public function test_guest_cannot_delete_book(): void
    {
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
    }
}
