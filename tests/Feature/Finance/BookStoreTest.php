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
 * R03 — book.store: JSON books field, income/expense/mixed batch,
 *        details, user/category/date/debe/haber/saldo, AJAX and redirect.
 *        Scenario: 1000 income + 500 income - 200 expense = net 1300.
 */
class BookStoreTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private User $user;
    private Category $incomeChild;
    private Category $expenseChild;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->user = $this->createAdminUser();

        $incomeParent        = Category::create(['name' => 'ingreso']);
        $expenseParent       = Category::create(['name' => 'egreso']);
        $this->incomeChild   = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);
        $this->expenseChild  = Category::create(['name' => 'Servicios', 'category_id' => $expenseParent->id]);

        Business::create(['saldo_total' => 0]);
    }

    private function booksJson(array $entries): string
    {
        return json_encode(array_map(fn($e) => array_merge(['more_description' => []], $e), $entries));
    }

    public function test_single_income_stores_book_and_updates_saldo(): void
    {
        $books = $this->booksJson([[
            'date'        => '2024-01-15',
            'type'        => 'ingreso',
            'amount'      => 1000,
            'description' => 'Ofrenda enero',
            'category_id' => $this->incomeChild->id,
        ]]);

        $this->actingAs($this->user)->post('/admin/book', ['books' => $books])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('books', [
            'haber'       => 1000,
            'debe'        => 0,
            'saldo'       => 1000,
            'type'        => 'ingreso',
            'category_id' => $this->incomeChild->id,
            'user_id'     => $this->user->id,
        ]);
        $this->assertDatabaseHas('businesses', ['saldo_total' => 1000]);
    }

    public function test_single_expense_stores_book_and_updates_saldo(): void
    {
        Business::first()->update(['saldo_total' => 500]);

        $books = $this->booksJson([[
            'date'        => '2024-01-16',
            'type'        => 'egreso',
            'amount'      => 200,
            'description' => 'Pago servicios',
            'category_id' => $this->expenseChild->id,
        ]]);

        $this->actingAs($this->user)->post('/admin/book', ['books' => $books]);

        $this->assertDatabaseHas('books', [
            'debe'        => 200,
            'haber'       => 0,
            'saldo'       => 200,
            'type'        => 'egreso',
        ]);
        // Net change: -200 from 500 = 300
        $this->assertDatabaseHas('businesses', ['saldo_total' => 300]);
    }

    public function test_mixed_batch_net_1300(): void
    {
        $books = $this->booksJson([
            ['date' => '2024-02-01', 'type' => 'ingreso', 'amount' => 1000, 'description' => 'I1', 'category_id' => $this->incomeChild->id],
            ['date' => '2024-02-02', 'type' => 'ingreso', 'amount' => 500,  'description' => 'I2', 'category_id' => $this->incomeChild->id],
            ['date' => '2024-02-03', 'type' => 'egreso',  'amount' => 200,  'description' => 'E1', 'category_id' => $this->expenseChild->id],
        ]);

        $this->actingAs($this->user)->post('/admin/book', ['books' => $books]);

        $this->assertDatabaseHas('businesses', ['saldo_total' => 1300]);
        $this->assertDatabaseCount('books', 3);
    }

    public function test_ajax_request_returns_json_message_and_data(): void
    {
        $books = $this->booksJson([[
            'date'        => '2024-03-01',
            'type'        => 'ingreso',
            'amount'      => 500,
            'description' => 'Ajax test',
            'category_id' => $this->incomeChild->id,
        ]]);

        $this->actingAs($this->user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/admin/book', ['books' => $books])
            ->assertStatus(200)
            ->assertJsonStructure(['message', 'data']);
    }

    public function test_book_store_persists_more_descriptions(): void
    {
        $books = $this->booksJson([[
            'date'        => '2024-03-10',
            'type'        => 'ingreso',
            'amount'      => 300,
            'description' => 'Con detalle',
            'category_id' => $this->incomeChild->id,
            'more_description' => [
                ['name' => 'Detalle 1', 'price' => 100],
                ['name' => 'Detalle 2', 'price' => 200],
            ],
        ]]);

        $this->actingAs($this->user)->post('/admin/book', ['books' => $books]);
        $this->assertDatabaseCount('more_description_books', 2);
    }

    public function test_guest_cannot_store_book(): void
    {
        $this->post('/admin/book', ['books' => '[]'])->assertRedirect('/admin/login');
    }
}
