<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(RefreshDatabase::class);

it('rate limits and accepts only the exact gw1 query envelope without Gateway calls', function (): void {
    Http::preventStrayRequests();
    $challenge = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $token = implode('.', [
        'gw1',
        '00000000-0000-4000-8000-000000000001',
        '00000000-0000-4000-8000-000000000002',
        '00000000-0000-4000-8000-000000000003',
        '00000000-0000-4000-8000-000000000004',
        $challenge,
    ]);

    $route = app('router')->getRoutes()->getByName('gateway.link');
    $middleware = $route->gatherMiddleware();
    expect($route)->not->toBeNull()
        ->and($route->methods())->toContain('GET')
        ->and($middleware)->toContain('throttle:10,1')
        ->and(array_search(\App\Modules\Gateway\Presentation\Http\Middleware\ProtectGatewayLoginSession::class, $middleware, true))
        ->toBeLessThan(array_search('throttle:10,1', $middleware, true));

    $this->get('/gateway/link?'.http_build_query(['token' => $token]))
        ->assertRedirect('/admin/login')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertDontSee($token);
    $this->assertDatabaseCount('personal_access_tokens', 0);
    Http::assertNothingSent();

    $this->get('/gateway/link?'.http_build_query([
        'token' => $token,
        'extra' => 'must-not-be-accepted',
    ]))->assertRedirect('/admin/login')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Referrer-Policy', 'no-referrer');
    expect(session()->has('gateway.login.pending_context'))->toBeTrue();
    $this->assertDatabaseCount('personal_access_tokens', 0);
    Http::assertNothingSent();
});

it('keeps no-store and no-referrer headers on format errors and rate-limit responses', function (): void {
    Http::preventStrayRequests();
    $bad = $this->get('/gateway/link?token=not-a-link');
    $bad->assertRedirect('/admin/login')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertDontSee('not-a-link');

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77']);
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->get('/gateway/link?token=invalid')->assertRedirect('/admin/login')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    $this->get('/gateway/link?token=invalid')->assertStatus(429)
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Referrer-Policy', 'no-referrer');
    $this->assertDatabaseCount('personal_access_tokens', 0);
    Http::assertNothingSent();
});
