<?php

declare(strict_types=1);

namespace Tests\Feature\Whatsapp;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\MonthlyClosure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R14 — Monthly PDF send: synthetic recipients, media payload, error response.
 */
class MonthlyPdfSendTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private User $user;
    private MonthlyClosure $closure;
    // whatsapp_instance is varchar(11)
    private string $baseUrl = 'https://whatsapp.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->user = $this->createAdminUser();

        Business::create([
            'name'               => 'Test Church',
            'whatsapp_instance'  => 'TST_INST01',
            'state_connection'   => true,
            'saldo_total'        => 0,
        ]);

        $incomeParent = Category::create(['name' => 'ingreso']);
        Category::create(['name' => 'egreso']);
        $incomeChild = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);

        Book::create([
            'date'        => '2024-01-05',
            'debe'        => 0,
            'haber'       => 500,
            'saldo'       => 500,
            'type'        => 'ingreso',
            'description' => 'Test',
            'category_id' => $incomeChild->id,
            'user_id'     => $this->user->id,
        ]);

        $this->closure = MonthlyClosure::create([
            'total_haber'      => 500,
            'total_debe'       => 0,
            'total_debe_haber' => 500,
            'total_anterior'   => 0,
            'total_cierre'     => 500,
            'description'      => 'Test',
            'start_date'       => '2024-01-01',
            'end_date'         => '2024-01-31',
        ]);
    }

    public function test_send_monthly_pdf_calls_whatsapp_send_media(): void
    {
        Http::fake([
            "{$this->baseUrl}/session/status/*"    => Http::response(json_encode(['message' => 'session_not_connected']), 200, ['Content-Type' => 'application/json']),
            "{$this->baseUrl}/client/sendMessage/*" => Http::response(json_encode(['success' => true]), 200, ['Content-Type' => 'application/json']),
        ]);

        $response = $this->actingAs($this->user)->post('/admin/close-monthly-box/report/pdf/enviar', [
            'monthly_id'  => $this->closure->id,
            'contacts'    => ['5591600000001@c.us'],
            'category_id' => 0,
        ]);

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));
        Http::assertSent(fn($r) => str_contains($r->url(), '/client/sendMessage/'));
    }

    public function test_send_pdf_to_multiple_recipients(): void
    {
        Http::fake([
            "{$this->baseUrl}/session/status/*"    => Http::response(json_encode(['message' => 'session_not_connected']), 200, ['Content-Type' => 'application/json']),
            "{$this->baseUrl}/client/sendMessage/*" => Http::response(json_encode(['success' => true]), 200, ['Content-Type' => 'application/json']),
        ]);

        $this->actingAs($this->user)->post('/admin/close-monthly-box/report/pdf/enviar', [
            'monthly_id'  => $this->closure->id,
            'contacts'    => ['5591600000001@c.us', '5591600000002@c.us'],
            'category_id' => 0,
        ]);

        // 1 status (constructor) + 2 sendMessage calls
        Http::assertSentCount(3);
    }

    public function test_guest_cannot_send_monthly_pdf(): void
    {
        $this->post('/admin/close-monthly-box/report/pdf/enviar', [
            'monthly_id' => $this->closure->id,
            'contacts'   => ['5591600000001@c.us'],
        ])->assertRedirect('/admin/login');
    }
}
