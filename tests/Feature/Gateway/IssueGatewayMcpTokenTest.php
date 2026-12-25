<?php

declare(strict_types=1);

use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\PersonalAccessToken;

uses(RefreshDatabase::class);

function technicalTokenExpiry(int $seconds = 3600): string
{
    return now()->addSeconds($seconds)->utc()->format('Y-m-d\TH:i:s\Z');
}

it('issues the bound singleton technical token once with a secret-only export and explicit expiry', function (): void {
    $expiry = technicalTokenExpiry();
    $integration = GatewayIntegration::query()->create([
        'gateway_project_id' => '7c6428cc-7e33-4e72-9e9d-a5386a9a7b33',
    ]);

    expect(Artisan::call('gateway:mcp-token:issue', ['--expires-at' => $expiry]))->toBe(0);
    $output = trim(Artisan::output());
    expect($output)->toMatch('/\A[A-Za-z0-9._~+\/-]+=*\z/')
        ->and($output)->not->toContain('|');

    $token = PersonalAccessToken::query()->sole();
    expect($token->tokenable_type)->toBe($integration->getMorphClass())
        ->and((int) $token->tokenable_id)->toBe(1)
        ->and($token->name)->toBe('gateway-technical')
        ->and($token->abilities)->toBe(['mcp:discover', 'mcp:call'])
        ->and($token->expires_at->getTimestamp())->toBe(
            DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $expiry, new DateTimeZone('UTC'))->getTimestamp(),
        )
        ->and($token->token)->toBe(hash('sha256', $output))
        ->and($output)->not->toBe($token->token);
});

it('does not issue or export credentials without the bound singleton project', function (): void {
    expect(Artisan::call('gateway:mcp-token:issue', ['--expires-at' => technicalTokenExpiry()]))->toBe(1)
        ->and(Artisan::output())->toContain('absent or not bound');
    $this->assertDatabaseCount('personal_access_tokens', 0);

    GatewayIntegration::query()->create([]);
    expect(Artisan::call('gateway:mcp-token:issue', ['--expires-at' => technicalTokenExpiry()]))->toBe(1)
        ->and(Artisan::output())->toContain('absent or not bound');
    $this->assertDatabaseCount('personal_access_tokens', 0);

    GatewayIntegration::query()->findOrFail(1)->update(['gateway_project_id' => 'not-a-project-uuid']);
    expect(Artisan::call('gateway:mcp-token:issue', ['--expires-at' => technicalTokenExpiry()]))->toBe(1)
        ->and(Artisan::output())->toContain('absent or not bound');
    $this->assertDatabaseCount('personal_access_tokens', 0)
        ->assertDatabaseCount('users', 0);
});

it('requires an explicit strictly formatted future expiry without issuing a token', function (): void {
    foreach ([
        null,
        '2027-01-01',
        '2027-02-30T12:00:00Z',
        now()->subSecond()->utc()->format('Y-m-d\TH:i:s\Z'),
    ] as $expiry) {
        $arguments = $expiry === null ? [] : ['--expires-at' => $expiry];
        expect(Artisan::call('gateway:mcp-token:issue', $arguments))->toBe(2);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
});
