<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\MonthlyClosure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R07 — Monthly first/consecutive closures, prior balance,
 *        invalid/overlapping/empty ranges.
 */
class MonthlyClosureTest extends TestCase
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

        $incomeParent       = Category::create(['name' => 'ingreso']);
        $expenseParent      = Category::create(['name' => 'egreso']);
        $this->incomeChild  = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);
        $this->expenseChild = Category::create(['name' => 'Servicios', 'category_id' => $expenseParent->id]);
        Business::create(['saldo_total' => 0]);
    }

    private function createBook(string $date, string $type, float $amount): void
    {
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
    }

    private function closeRange(string $start, string $end)
    {
        return $this->actingAs($this->user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/admin/close-monthly-box/close', ['date_start' => $start, 'date_end' => $end]);
    }

    public function test_monthly_closure_index_loads(): void
    {
        // Create a book so lastRecordedDate() returns non-null (pre-existing Blade requirement)
        $this->createBook('2024-01-05', 'ingreso', 100);
        $this->actingAs($this->user)->get('/admin/monthly-box/')->assertStatus(200);
    }

    public function test_first_closure_calculates_correctly(): void
    {
        $this->createBook('2024-01-05', 'ingreso', 1000);
        $this->createBook('2024-01-15', 'egreso', 200);

        $response = $this->closeRange('2024-01-01', '2024-01-31');
        $data = $response->assertStatus(200)->json();
        $this->assertEquals(1, $data['codigo']);

        $closure = MonthlyClosure::first();
        $this->assertNotNull($closure);
        $this->assertEquals(1000, $closure->total_haber);
        $this->assertEquals(200, $closure->total_debe);
        $this->assertEquals(0, $closure->total_anterior);
        $this->assertEquals(800, $closure->total_cierre);
    }

    public function test_consecutive_closure_carries_prior_balance(): void
    {
        $this->createBook('2024-01-05', 'ingreso', 1000);
        $this->closeRange('2024-01-01', '2024-01-31');

        $this->createBook('2024-02-10', 'ingreso', 500);
        $response = $this->closeRange('2024-02-01', '2024-02-29');

        $data = $response->json();
        $this->assertEquals(1, $data['codigo']);

        $second = MonthlyClosure::orderBy('id', 'desc')->first();
        $this->assertEquals(1000, $second->total_anterior);
        $this->assertEquals(1500, $second->total_cierre);
    }

    public function test_overlapping_range_rejected(): void
    {
        $this->createBook('2024-01-05', 'ingreso', 100);
        $this->closeRange('2024-01-01', '2024-01-31');

        $response = $this->closeRange('2024-01-15', '2024-02-15');
        $this->assertEquals(0, $response->json('codigo'));
        $this->assertDatabaseCount('monthly_closure', 1);
    }

    public function test_invalid_range_end_before_start_rejected(): void
    {
        $response = $this->closeRange('2024-03-31', '2024-03-01');
        $this->assertEquals(0, $response->json('codigo'));
    }

    public function test_guest_cannot_perform_monthly_closure(): void
    {
        $this->post('/admin/close-monthly-box/close', ['date_start' => '2024-01-01', 'date_end' => '2024-01-31'])
            ->assertRedirect('/admin/login');
    }
}
