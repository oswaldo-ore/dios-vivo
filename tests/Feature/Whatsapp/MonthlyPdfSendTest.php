<?php

declare(strict_types=1);

namespace Tests\Feature\Whatsapp;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\MonthlyClosure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

/**
 * R14 — Monthly PDF send: synthetic recipients, media payload, error response.
 */
uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->user = $this->createAdminUser();
    $this->baseUrl = 'https://whatsapp.test';

    Business::create([
        'name'               => 'Test Church',
        'whatsapp_instance'  => 'TST_INST01',
        'state_connection'   => true,
        'saldo_total'        => 0,
    ]);

    [$incomeParent] = $this->seedParentCategories();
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
});

test('send monthly pdf calls whatsapp send media', function (): void {
    Http::fake([
        "{$this->baseUrl}/client/sendMessage/TST_INST01" => Http::response(['success' => true]),
    ]);

    $response = $this->actingAs($this->user)->post('/admin/close-monthly-box/report/pdf/enviar', [
        'monthly_id'  => $this->closure->id,
        'contacts'    => ['00000000001@c.us'],
        'category_id' => 0,
    ]);

    $response->assertStatus(200);
    $this->assertTrue($response->json('success'));
    Http::assertSent(fn($r) => $r->method() === 'POST'
        && $r->url() === "{$this->baseUrl}/client/sendMessage/TST_INST01"
        && $r->hasHeader('Accept', 'application/json')
        && $r->hasHeader('x-api-key', 'test-only')
        && $r['chatId'] === '00000000001@c.us'
        && $r['contentType'] === 'MessageMedia'
        && isset($r['content']['data'], $r['content']['filename'], $r['content']['mimetype']));
});

test('send pdf to multiple recipients', function (): void {
    Http::fake([
        "{$this->baseUrl}/client/sendMessage/TST_INST01" => Http::response(['success' => true]),
    ]);

    $this->actingAs($this->user)->post('/admin/close-monthly-box/report/pdf/enviar', [
        'monthly_id'  => $this->closure->id,
        'contacts'    => ['00000000001@c.us', '00000000002@c.us'],
        'category_id' => 0,
    ]);

    Http::assertSentCount(2);
    foreach (['00000000001@c.us', '00000000002@c.us'] as $recipient) {
        Http::assertSent(fn($r) => $r->url() === "{$this->baseUrl}/client/sendMessage/TST_INST01"
            && $r['chatId'] === $recipient
            && $r['contentType'] === 'MessageMedia');
    }
});

test('guest cannot send monthly pdf', function (): void {
    $this->post('/admin/close-monthly-box/report/pdf/enviar', [
        'monthly_id' => $this->closure->id,
        'contacts'   => ['00000000001@c.us'],
    ])->assertRedirect('/admin/login');
});

test('monthly pdf send attempts request when whatsapp returns an upstream error', function (): void {
    Http::fake([
        "{$this->baseUrl}/client/sendMessage/TST_INST01" => Http::response(['success' => false, 'message' => 'synthetic failure'], 500),
    ]);

    $response = $this->actingAs($this->user)->post('/admin/close-monthly-box/report/pdf/enviar', [
        'monthly_id' => $this->closure->id,
        'contacts' => ['00000000001@c.us'],
        'category_id' => 0,
    ]);

    $response->assertOk();
    Http::assertSent(fn($r) => $r->method() === 'POST'
        && $r->url() === "{$this->baseUrl}/client/sendMessage/TST_INST01"
        && $r->hasHeader('Accept', 'application/json')
        && $r->hasHeader('x-api-key', 'test-only')
        && $r['chatId'] === '00000000001@c.us'
        && $r['contentType'] === 'MessageMedia'
        && $r['content']['filename'] === 'Reporte 2024-01-01 2024-01-31.pdf'
        && $r['content']['mimetype'] === 'application/pdf'
        && is_string($r['content']['data'])
        && $r['content']['data'] !== '');
});

test('missing monthly closure returns local failure without whatsapp request', function (): void {
    Http::fake([
        "{$this->baseUrl}/client/sendMessage/TST_INST01" => Http::response(['success' => true]),
    ]);

    $this->actingAs($this->user)->post('/admin/close-monthly-box/report/pdf/enviar', [
        'monthly_id' => 99999999,
        'contacts' => ['00000000001@c.us'],
        'category_id' => 0,
    ])->assertOk()->assertJsonPath('success', false);

    Http::assertNothingSent();
});
