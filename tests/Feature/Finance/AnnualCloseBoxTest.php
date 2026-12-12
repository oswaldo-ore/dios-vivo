<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\CloseBox;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R08 — Annual totals, duplicate/empty year, prior balance.
 */
class AnnualCloseBoxTest extends TestCase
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
            'category_id' => $this->incomeChild->id,
            'user_id'     => $this->user->id,
        ]);
    }

    private function closeYear(int $year)
    {
        return $this->actingAs($this->user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/admin/close-box/close/', ['year' => $year]);
    }

    public function test_annual_close_index_loads(): void
    {
        $this->actingAs($this->user)->get('/admin/close-box/')->assertStatus(200);
    }

    public function test_close_year_creates_close_box_record(): void
    {
        $this->createBook('2023-06-01', 'ingreso', 1500);
        $this->createBook('2023-11-01', 'egreso', 300);

        $data = $this->closeYear(2023)->assertStatus(200)->json();
        $this->assertEquals(1, $data['codigo']);

        $closeBox = CloseBox::where('year', 2023)->first();
        $this->assertNotNull($closeBox);
        $this->assertEquals(1500, $closeBox->total_haber);
        $this->assertEquals(300, $closeBox->total_debe);
        $this->assertEquals(1200, $closeBox->total_saldo);
    }

    public function test_duplicate_year_closure_rejected(): void
    {
        $this->createBook('2023-06-01', 'ingreso', 500);
        $this->closeYear(2023);

        $data = $this->closeYear(2023)->json();
        $this->assertEquals(0, $data['codigo']);
        $this->assertDatabaseCount('close_boxes', 1);
    }

    public function test_guest_cannot_perform_annual_closure(): void
    {
        $this->post('/admin/close-box/close/', ['year' => 2023])
            ->assertRedirect('/admin/login');
    }
}
