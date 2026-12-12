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
 * R12 — Public report flags, date range, expiry command,
 *        business settings.
 */
class PublicReportTest extends TestCase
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
    }

    public function test_public_report_redirects_when_flag_disabled(): void
    {
        Business::create(['name' => 'Test Church', 'show_report_public' => false, 'saldo_total' => 0]);
        $this->get('/reporte/')->assertRedirect('admin');
    }

    public function test_public_report_renders_when_flag_enabled(): void
    {
        Book::create([
            'date'        => '2024-01-05',
            'debe'        => 0,
            'haber'       => 100,
            'saldo'       => 100,
            'type'        => 'ingreso',
            'description' => 'Test',
            'category_id' => $this->incomeChild->id,
            'user_id'     => $this->user->id,
        ]);

        Business::create([
            'name'                     => 'Test Church',
            'show_report_public'       => true,
            'start_date_report_public' => '2024-01-01',
            'end_date_report_public'   => '2024-01-31',
            'saldo_total'              => 100,
        ]);

        $this->get('/reporte/')->assertStatus(200);
    }

    public function test_clear_report_public_clears_flags(): void
    {
        Business::create(['name' => 'Test Church', 'show_report_public' => true, 'saldo_total' => 0]);

        $this->actingAs($this->user)->post('/admin/business/clear/report/public')
            ->assertStatus(200);

        $this->assertDatabaseHas('businesses', ['show_report_public' => false]);
    }

    public function test_disabled_report_public_command_exits_zero(): void
    {
        Business::create([
            'name'               => 'Test Church',
            'show_report_public' => true,
            'date_close_show'    => now()->subDay()->format('Y-m-d'),
            'saldo_total'        => 0,
        ]);

        $this->artisan('reportpublic:disabled')->assertExitCode(0);
    }
}
