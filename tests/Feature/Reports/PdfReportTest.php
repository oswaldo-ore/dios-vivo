<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\MonthlyClosure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R11 — Daily/monthly PDF download returns PDF content, missing ID returns 404.
 */
class PdfReportTest extends TestCase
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

        Business::create(['name' => 'test church', 'saldo_total' => 0]);
    }

    private function createBook(string $date, float $amount): void
    {
        Book::create([
            'date'        => $date,
            'debe'        => 0,
            'haber'       => $amount,
            'saldo'       => $amount,
            'type'        => 'ingreso',
            'description' => 'Test',
            'category_id' => $this->incomeChild->id,
            'user_id'     => $this->user->id,
        ]);
    }

    public function test_download_book_pdf_returns_pdf(): void
    {
        $this->createBook('2024-01-05', 500);

        $response = $this->actingAs($this->user)
            ->get('/admin/download-libro-pdf?date_reporte=2024-01-01 a 2024-01-31&category_report=0');

        $response->assertStatus(200);
        $this->assertStringContainsString('pdf', strtolower($response->headers->get('Content-Type') ?? ''));
    }

    public function test_monthly_pdf_download_returns_pdf(): void
    {
        $this->createBook('2024-01-05', 1000);

        $closure = MonthlyClosure::create([
            'total_haber'      => 1000,
            'total_debe'       => 0,
            'total_debe_haber' => 1000,
            'total_anterior'   => 0,
            'total_cierre'     => 1000,
            'description'      => 'Test closure',
            'start_date'       => '2024-01-01',
            'end_date'         => '2024-01-31',
        ]);

        $response = $this->actingAs($this->user)
            ->get("/admin/close-monthly-box/report/pdf?monthly_id={$closure->id}&category_id=0");

        $response->assertStatus(200);
        $this->assertStringContainsString('pdf', strtolower($response->headers->get('Content-Type') ?? ''));
    }

    public function test_missing_monthly_closure_returns_404(): void
    {
        $this->actingAs($this->user)
            ->get('/admin/close-monthly-box/report/pdf?monthly_id=99999&category_id=0')
            ->assertStatus(404);
    }

    public function test_guest_cannot_download_pdf(): void
    {
        $this->get('/admin/download-libro-pdf?date_start=2024-01-01&date_end=2024-01-31&category_id=0')
            ->assertRedirect('/admin/login');
    }
}
