<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R09 — Daily v1/v2 filters, parent categories, soft deletes, empty results, decimal totals.
 * R10 — Annual grouping, dashboard statistics.
 */
class ReportFilterTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private User $user;
    private Category $incomeParent;
    private Category $expenseParent;
    private Category $incomeChild;
    private Category $expenseChild;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->user = $this->createAdminUser();

        $this->incomeParent  = Category::create(['name' => 'ingreso']);
        $this->expenseParent = Category::create(['name' => 'egreso']);
        $this->incomeChild   = Category::create(['name' => 'Ofrendas', 'category_id' => $this->incomeParent->id]);
        $this->expenseChild  = Category::create(['name' => 'Servicios', 'category_id' => $this->expenseParent->id]);
        Business::create(['saldo_total' => 0]);
    }

    private function createBook(string $date, string $type, float $amount, ?int $catId = null): Book
    {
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
    }

    public function test_get_book_range_v1_returns_books_in_date_range(): void
    {
        $this->createBook('2024-01-05', 'ingreso', 100);
        $this->createBook('2024-02-10', 'ingreso', 200);

        $response = $this->actingAs($this->user)
            ->getJson('/admin/report/range?date_start=2024-01-01&date_end=2024-01-31&category_id=0');

        $response->assertStatus(200)->assertJsonStructure(['books', 'message']);
        $this->assertCount(1, $response->json('books'));
    }

    public function test_get_book_range_v2_returns_data(): void
    {
        $this->createBook('2024-01-05', 'ingreso', 100);

        $this->actingAs($this->user)
            ->getJson('/admin/report/range/v2?date_start=2024-01-01&date_end=2024-01-31&category_id=0')
            ->assertStatus(200)
            ->assertJsonStructure(['books', 'message']);
    }

    public function test_filter_by_income_parent_includes_children(): void
    {
        $this->createBook('2024-01-05', 'ingreso', 300, $this->incomeChild->id);
        $this->createBook('2024-01-05', 'egreso', 100, $this->expenseChild->id);

        $response = $this->actingAs($this->user)
            ->getJson("/admin/report/range?date_start=2024-01-01&date_end=2024-01-31&category_id={$this->incomeParent->id}");

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('books'));
    }

    public function test_soft_deleted_books_excluded_from_range(): void
    {
        $book = $this->createBook('2024-01-05', 'ingreso', 100);
        $book->delete();

        $response = $this->actingAs($this->user)
            ->getJson('/admin/report/range?date_start=2024-01-01&date_end=2024-01-31&category_id=0');

        $response->assertStatus(200);
        $this->assertEmpty($response->json('books'));
    }

    public function test_empty_range_returns_empty_result(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson('/admin/report/range?date_start=2020-01-01&date_end=2020-01-31&category_id=0');

        $response->assertStatus(200);
        $this->assertEmpty($response->json('books'));
    }

    public function test_yearly_report_index_loads(): void
    {
        $this->actingAs($this->user)->get('/admin/report/yearly')->assertStatus(200);
    }

    public function test_yearly_report_by_year_returns_response(): void
    {
        $this->createBook('2024-03-01', 'ingreso', 1000);

        $this->actingAs($this->user)
            ->getJson('/admin/report/yearly/year?year=2024&category_id=0&show_category=0')
            ->assertStatus(200);
    }

    public function test_dashboard_index_loads(): void
    {
        $this->actingAs($this->user)->get('/admin')->assertStatus(200);
    }

    public function test_guest_cannot_access_reports(): void
    {
        $this->get('/admin/report')->assertRedirect('/admin/login');
    }
}
