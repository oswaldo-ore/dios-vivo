<?php

declare(strict_types=1);

namespace Tests\Feature\Whatsapp;

use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsRoles;

/**
 * R13 — WhatsApp session/QR/chats/contacts/verify/terminate,
 *        fake HTTP contracts, DB state, errors.
 */
uses(RefreshDatabase::class, SeedsRoles::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->user = $this->createAdminUser();
    // whatsapp_instance column is varchar(11) — max 11 chars
    $this->instance = 'TST_INST01';
    $this->baseUrl = 'https://whatsapp.test';

    $this->business = Business::create([
        'name'               => 'Test Church',
        'whatsapp_instance'  => $this->instance,
        'state_connection'   => false,
        'saldo_total'        => 0,
    ]);

    $this->fakeDisconnected = function (): void {
        Http::fake([
            "{$this->baseUrl}/session/status/{$this->instance}" => Http::response(
                json_encode(['message' => 'session_not_connected']),
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);
    };

    $this->fakeConnected = function (): void {
        Http::fake([
            "{$this->baseUrl}/session/status/{$this->instance}" => Http::response(
                json_encode(['message' => 'session_connected']),
                200,
                ['Content-Type' => 'application/json']
            ),
            "{$this->baseUrl}/client/getClassInfo/{$this->instance}" => Http::response(
                json_encode(['success' => true, 'sessionInfo' => ['wid' => ['user' => '00000000001']]]),
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);
    };
});

test('status session returns json', function (): void {
    ($this->fakeDisconnected)();
    $this->actingAs($this->user)->get('/admin/whatsapp/status-session')
        ->assertStatus(200)
        ->assertJsonStructure(['message']);
    Http::assertSent(fn($r) => $r->method() === 'GET'
        && $r->url() === "{$this->baseUrl}/session/status/{$this->instance}"
        && $r->hasHeader('Accept', 'application/json')
        && $r->hasHeader('x-api-key', 'test-only'));
});

test('start session calls whatsapp api', function (): void {
    Http::fake([
        "{$this->baseUrl}/session/start/{$this->instance}" => Http::response(
            json_encode(['success' => true, 'message' => 'session_starting']),
            200,
            ['Content-Type' => 'application/json']
        ),
    ]);

    $this->actingAs($this->user)->get('/admin/whatsapp/start-session')
        ->assertStatus(200);

    Http::assertSent(fn($r) => $r->method() === 'GET'
        && $r->url() === "{$this->baseUrl}/session/start/{$this->instance}"
        && $r->hasHeader('Accept', 'application/json')
        && $r->hasHeader('x-api-key', 'test-only'));
});

test('verify session connected updates business state', function (): void {
    ($this->fakeConnected)();
    $this->actingAs($this->user)->get('/admin/whatsapp/verify-session')
        ->assertStatus(200);

    $this->assertDatabaseHas('businesses', [
        'state_connection'       => true,
        'phone_number_connected' => '00000000001',
    ]);
});

test('verify session disconnected clears business state', function (): void {
    $this->business->update(['state_connection' => true, 'phone_number_connected' => '591123']);
    ($this->fakeDisconnected)();

    $this->actingAs($this->user)->get('/admin/whatsapp/verify-session')
        ->assertStatus(200);

    $this->assertDatabaseHas('businesses', ['state_connection' => false]);
});

test('terminate session clears business', function (): void {
    $this->business->update(['state_connection' => true, 'phone_number_connected' => '591123']);

    Http::fake([
        "{$this->baseUrl}/session/terminate/{$this->instance}" => Http::response(
            json_encode(['success' => true]),
            200,
            ['Content-Type' => 'application/json']
        ),
    ]);

    $this->actingAs($this->user)->get('/admin/whatsapp/close-session')
        ->assertStatus(200);

    $this->assertDatabaseHas('businesses', [
        'state_connection'       => false,
        'phone_number_connected' => '',
    ]);
});

test('get chats returns json', function (): void {
    Http::fake([
        "{$this->baseUrl}/client/getChats/{$this->instance}" => Http::response(
            json_encode(['success' => true, 'chats' => []]),
            200,
            ['Content-Type' => 'application/json']
        ),
    ]);

    $this->actingAs($this->user)->get('/admin/whatsapp/get-chats')
        ->assertStatus(200);
});

test('qr endpoint returns image payload for disconnected session', function (): void {
    Http::fake([
        "{$this->baseUrl}/session/status/{$this->instance}" => Http::response(['message' => 'session_not_connected']),
        "{$this->baseUrl}/session/qr/{$this->instance}/image" => Http::response(
            ['qr' => 'synthetic-qr'], 200, ['Content-Type' => 'application/json']
        ),
    ]);

    $this->actingAs($this->user)->get('/admin/whatsapp/get-image-qr-base64')
        ->assertOk()
        ->assertJsonPath('qr', 'data:image/png;base64,synthetic-qr');
    Http::assertSentCount(2);
});

test('contacts endpoint renders contacts html through exact fake request', function (): void {
    Http::fake([
        "{$this->baseUrl}/client/getContacts/{$this->instance}" => Http::response([
            'success' => true,
            'contacts' => [(object) [
                'id' => (object) ['_serialized' => '00000000001@c.us'],
                'name' => 'Synthetic Contact',
                'number' => '00000000001',
                'isGroup' => false,
            ]],
        ]),
    ]);

    $response = $this->actingAs($this->user)->get('/admin/whatsapp/get-contacts-html');
    $response
        ->assertOk()
        ->assertJsonStructure(['html']);

    expect($response->json('html'))
        ->toContain('Synthetic Contact')
        ->toContain('00000000001')
        ->toContain('No');

    Http::assertSent(fn($r) => $r->method() === 'GET'
        && $r->url() === "{$this->baseUrl}/client/getContacts/{$this->instance}"
        && $r->hasHeader('Accept', 'application/json')
        && $r->hasHeader('x-api-key', 'test-only'));
});

test('whatsapp gateway errors are returned in response payload', function (): void {
    Http::fake([
        "{$this->baseUrl}/client/getChats/{$this->instance}" => Http::response(['message' => 'synthetic upstream error'], 500),
    ]);

    $this->actingAs($this->user)->get('/admin/whatsapp/get-chats')
        ->assertOk()
        ->assertJsonPath('message', 'synthetic upstream error');
    Http::assertSentCount(1);
});

test('all whatsapp requests go through fake', function (): void {
    ($this->fakeDisconnected)();
    $this->actingAs($this->user)->get('/admin/whatsapp/status-session');
    Http::assertSentCount(1);
});

test('guest cannot access whatsapp routes', function (): void {
    $this->get('/admin/whatsapp/start-session')->assertRedirect('/admin/login');
});
