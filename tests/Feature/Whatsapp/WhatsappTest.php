<?php

declare(strict_types=1);

namespace Tests\Feature\Whatsapp;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R13 — WhatsApp session/QR/chats/contacts/verify/terminate,
 *        fake HTTP contracts, DB state, errors.
 *        Http::fake() is used (Http::preventStrayRequests added in L9+).
 */
class WhatsappTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private User $user;
    private Business $business;
    // whatsapp_instance column is varchar(11) — max 11 chars
    private string $instance = 'TST_INST01';
    private string $baseUrl  = 'https://whatsapp.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->user = $this->createAdminUser();

        $this->business = Business::create([
            'name'               => 'Test Church',
            'whatsapp_instance'  => $this->instance,
            'state_connection'   => false,
            'saldo_total'        => 0,
        ]);
    }

    private function fakeDisconnected(): void
    {
        Http::fake([
            "{$this->baseUrl}/*" => Http::response(
                json_encode(['message' => 'session_not_connected']),
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);
    }

    private function fakeConnected(): void
    {
        Http::fake([
            "{$this->baseUrl}/session/status/*" => Http::response(
                json_encode(['message' => 'session_connected']),
                200,
                ['Content-Type' => 'application/json']
            ),
            "{$this->baseUrl}/client/getClassInfo/*" => Http::response(
                json_encode(['success' => true, 'sessionInfo' => ['wid' => ['user' => '59162008498']]]),
                200,
                ['Content-Type' => 'application/json']
            ),
            "{$this->baseUrl}/*" => Http::response(
                json_encode(['success' => true]),
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);
    }

    public function test_status_session_returns_json(): void
    {
        $this->fakeDisconnected();
        $this->actingAs($this->user)->get('/admin/whatsapp/status-session')
            ->assertStatus(200)
            ->assertJsonStructure(['message']);
    }

    public function test_start_session_calls_whatsapp_api(): void
    {
        Http::fake([
            "{$this->baseUrl}/session/start/*"  => Http::response(
                json_encode(['success' => true, 'message' => 'session_starting']),
                200,
                ['Content-Type' => 'application/json']
            ),
            "{$this->baseUrl}/session/status/*" => Http::response(
                json_encode(['message' => 'session_not_connected']),
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);

        $this->actingAs($this->user)->get('/admin/whatsapp/start-session')
            ->assertStatus(200);
    }

    public function test_verify_session_connected_updates_business_state(): void
    {
        $this->fakeConnected();
        $this->actingAs($this->user)->get('/admin/whatsapp/verify-session')
            ->assertStatus(200);

        $this->assertDatabaseHas('businesses', [
            'state_connection'       => true,
            'phone_number_connected' => '59162008498',
        ]);
    }

    public function test_verify_session_disconnected_clears_business_state(): void
    {
        $this->business->update(['state_connection' => true, 'phone_number_connected' => '591123']);
        $this->fakeDisconnected();

        $this->actingAs($this->user)->get('/admin/whatsapp/verify-session')
            ->assertStatus(200);

        $this->assertDatabaseHas('businesses', ['state_connection' => false]);
    }

    public function test_terminate_session_clears_business(): void
    {
        $this->business->update(['state_connection' => true, 'phone_number_connected' => '591123']);

        Http::fake([
            "{$this->baseUrl}/session/terminate/*" => Http::response(
                json_encode(['success' => true]),
                200,
                ['Content-Type' => 'application/json']
            ),
            "{$this->baseUrl}/*" => Http::response(
                json_encode(['message' => 'session_not_connected']),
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
    }

    public function test_get_chats_returns_json(): void
    {
        Http::fake([
            "{$this->baseUrl}/session/status/*" => Http::response(
                json_encode(['message' => 'session_not_connected']),
                200,
                ['Content-Type' => 'application/json']
            ),
            "{$this->baseUrl}/client/getChats/*" => Http::response(
                json_encode(['success' => true, 'chats' => []]),
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);

        $this->actingAs($this->user)->get('/admin/whatsapp/get-chats')
            ->assertStatus(200);
    }

    public function test_all_whatsapp_requests_go_through_fake(): void
    {
        $this->fakeDisconnected();
        $this->actingAs($this->user)->get('/admin/whatsapp/status-session');
        // All requests were intercepted by the fake; Http::assertSentCount verifies count
        Http::assertSentCount(2); // 1 from __construct (verifySessionV2) + 1 from statusSession
    }

    public function test_guest_cannot_access_whatsapp_routes(): void
    {
        $this->get('/admin/whatsapp/start-session')->assertRedirect('/admin/login');
    }
}
