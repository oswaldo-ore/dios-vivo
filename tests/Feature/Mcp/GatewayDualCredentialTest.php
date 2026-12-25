<?php

declare(strict_types=1);

use App\Mcp\Presentation\Support\StrictMcpJson;
use App\Models\User;
use App\Modules\Gateway\Application\TechnicalTokens\DTOs\GatewayTechnicalPrincipalDTO;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Concerns\SeedsRoles;

uses(RefreshDatabase::class, SeedsRoles::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->integration = GatewayIntegration::query()->create([
        'gateway_project_id' => '7c6428cc-7e33-4e72-9e9d-a5386a9a7b33',
    ]);
    $this->user = $this->createAdminUser('dual-auth@example.test');
    $this->technical = $this->integration->createToken('gateway-technical', [
        GatewayIntegration::MCP_DISCOVER,
        GatewayIntegration::MCP_CALL,
    ])->plainTextToken;
    $this->delegated = $this->user->createToken('gateway-mcp', ['mcp:execute'], now()->addHours(23))->plainTextToken;
});

function gatewayDualRequest(string $method = 'tools/list'): array
{
    return [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => $method,
        'params' => $method === 'tools/call'
            ? ['name' => 'get_balance', 'arguments' => new stdClass]
            : new stdClass,
    ];
}

function gatewayDualHeaders(string $technical, string $delegated): array
{
    if (str_contains($technical, '|')) {
        $technical = explode('|', $technical, 2)[1];
    }

    return [
        'X-Gateway-MCP-Token' => $technical,
        'Authorization' => 'Bearer '.$delegated,
    ];
}

test('both credentials authorize discovery and bind only request-local principals', function (): void {
    $captured = null;
    $project = 'legacy project key';
    $this->integration->forceFill(['gateway_project_id' => $project])->save();
    $resolved = PersonalAccessToken::findToken($this->delegated);
    expect($resolved instanceof PersonalAccessToken)->toBeTrue()
        ->and($resolved?->name)->toBe('gateway-mcp')
        ->and($resolved?->abilities)->toBe(['mcp:execute'])
        ->and($resolved?->created_at instanceof Illuminate\Support\Carbon)->toBeTrue()
        ->and($resolved?->expires_at instanceof Illuminate\Support\Carbon)->toBeTrue();
    $request = Illuminate\Http\Request::create('/mcp/dios-vivo', 'POST', server: [
        'HTTP_X_GATEWAY_MCP_TOKEN' => explode('|', $this->technical, 2)[1],
        'HTTP_AUTHORIZATION' => 'Bearer '.$this->delegated,
    ], content: json_encode(gatewayDualRequest(), JSON_THROW_ON_ERROR));
    $originalResolver = static fn () => null;
    $request->setUserResolver($originalResolver);
    $technical = null;
    $response = app(App\Mcp\Presentation\Middleware\RequireGatewayMcpPrincipal::class)->handle($request, function ($request) use (&$captured, &$technical) {
        $technical = $request->attributes->get(GatewayTechnicalPrincipalDTO::class);
        expect($request->attributes->has(GatewayIntegration::class))->toBeFalse();
        $captured = [
            $request->attributes->get(User::class),
            $request->attributes->get(App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor::class),
            $request->user(),
        ];

        return response()->json(['ok' => true]);
    });

    expect($response->getStatusCode())->toBe(200)
        ->and($technical)->toBeInstanceOf(GatewayTechnicalPrincipalDTO::class)
        ->and($technical->toArray())->toBe([
            'project_id' => $project,
            'abilities' => [GatewayIntegration::MCP_DISCOVER, GatewayIntegration::MCP_CALL],
        ])
        ->and(array_map(static fn ($model) => $model?->getKey(), $captured))->toBe([
            $this->user->getKey(), $this->user->getKey(), $this->user->getKey(),
        ])
        ->and($request->attributes->has(GatewayTechnicalPrincipalDTO::class))->toBeFalse()
        ->and($request->attributes->has(User::class))->toBeFalse()
        ->and($request->attributes->has(App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor::class))->toBeFalse()
        ->and($request->getUserResolver())->toBe($originalResolver);
});

test('technical credential is checked first and returns the exact pre-dispatch contract', function (): void {
    $this->withHeaders(['Authorization' => 'Bearer invalid'])
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertUnauthorized()
        ->assertExactJson(['code' => 'technical_credential_invalid', 'message' => 'Technical credential is invalid.']);

    $limited = $this->integration->createToken('discover-only', [GatewayIntegration::MCP_DISCOVER])->plainTextToken;
    $this->withHeaders(gatewayDualHeaders($limited, 'invalid'))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest('tools/call'))
        ->assertForbidden()
        ->assertExactJson(['code' => 'technical_access_denied', 'message' => 'Technical credential is not authorized.']);

    $this->withHeaders(['X-Gateway-MCP-Token' => explode('|', $this->technical, 2)[1]])
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertUnauthorized()
        ->assertExactJson(['code' => 'delegated_token_invalid', 'message' => 'Delegated credential is invalid.']);
});

test('unbound or invalid technical project scope is denied before delegated lookup', function (): void {
    foreach ([null, '', "invalid\nproject"] as $projectId) {
        $this->integration->forceFill(['gateway_project_id' => $projectId])->save();

        $this->withHeaders(gatewayDualHeaders($this->technical, 'invalid'))
            ->postJson('/mcp/dios-vivo', gatewayDualRequest())
            ->assertForbidden()
            ->assertExactJson([
                'code' => 'technical_access_denied',
                'message' => 'Technical credential is not authorized.',
            ]);
    }
});

test('technical credentials reject the full Sanctum token and a user-owned secret', function (): void {
    $userToken = $this->user->createToken('wrong-technical-owner', [GatewayIntegration::MCP_DISCOVER])->plainTextToken;
    foreach ([$this->technical, explode('|', $userToken, 2)[1]] as $credential) {
        $this->postJson('/mcp/dios-vivo', gatewayDualRequest(), [
            'X-Gateway-MCP-Token' => $credential,
            'Authorization' => 'Bearer '.$this->delegated,
        ])->assertUnauthorized()
            ->assertExactJson(['code' => 'technical_credential_invalid', 'message' => 'Technical credential is invalid.']);
    }
});

test('technical ability gates precede protocol and delegated credential errors', function (): void {
    $callOnly = $this->integration->createToken('call-only', [GatewayIntegration::MCP_CALL])->plainTextToken;
    $headers = [
        'HTTP_X_GATEWAY_MCP_TOKEN' => explode('|', $callOnly, 2)[1],
        'HTTP_AUTHORIZATION' => 'Bearer invalid',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json, text/event-stream',
    ];
    $malformed = '{"jsonrpc":';

    $this->call('POST', '/mcp/dios-vivo', [], [], [], $headers, $malformed)
        ->assertForbidden()
        ->assertJsonPath('code', 'technical_access_denied');

    $headers['HTTP_X_GATEWAY_MCP_TOKEN'] = explode('|', $this->technical, 2)[1];
    $this->call('POST', '/mcp/dios-vivo', [], [], [], $headers, $malformed)
        ->assertBadRequest()
        ->assertJsonPath('error.code', -32700);

    $this->postJson('/mcp/dios-vivo', gatewayDualRequest('resources/list'), gatewayDualHeaders($this->technical, 'invalid'))
        ->assertForbidden()
        ->assertJsonPath('code', 'technical_access_denied');
});

test('delegated credential requires the complete exact Sanctum wire token', function (): void {
    [, $secret] = explode('|', $this->delegated, 2);
    $id = (int) explode('|', $this->delegated, 2)[0];
    $technicalPlainToken = $this->technical;

    foreach ([
        $secret,
        ($id + 1).'|'.$secret,
        '0'.$id.'|'.$secret,
        'prefix'.$this->delegated,
        $this->delegated.str_repeat('x', 8193),
        $this->delegated.' ',
        $this->delegated."\u{00E9}",
        $technicalPlainToken,
    ] as $malformed) {
        $this->withHeaders(gatewayDualHeaders($this->technical, $malformed))
            ->postJson('/mcp/dios-vivo', gatewayDualRequest())
            ->assertUnauthorized()
            ->assertExactJson([
                'code' => 'delegated_token_invalid',
                'message' => 'Delegated credential is invalid.',
            ]);
    }
});

test('delegated PAT accepts the exact 86400-second lifetime and denies a soft-deleted User', function (): void {
    $patId = explode('|', $this->delegated, 2)[0];
    $now = now()->getTimestamp();
    PersonalAccessToken::query()->findOrFail($patId)->forceFill([
        'created_at' => Illuminate\Support\Carbon::createFromTimestamp($now - 86_340),
        'expires_at' => Illuminate\Support\Carbon::createFromTimestamp($now + 60),
    ])->save();

    $this->withHeaders(gatewayDualHeaders($this->technical, $this->delegated))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertOk();

    $deletedPat = $this->user->createToken('gateway-mcp', ['mcp:execute'], now()->addHours(1))->plainTextToken;
    $this->user->delete();
    $this->withHeaders(gatewayDualHeaders($this->technical, $deletedPat))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertForbidden()
        ->assertExactJson([
            'code' => 'delegated_access_denied',
            'message' => 'Delegated credential is not authorized.',
        ]);
});

test('technical credential respects configured Sanctum maximum age', function (): void {
    config(['sanctum.expiration' => 1]);
    $technicalId = explode('|', $this->technical, 2)[0];
    PersonalAccessToken::query()->findOrFail($technicalId)
        ->forceFill(['created_at' => now()->subMinutes(2)])
        ->save();

    $this->withHeaders(gatewayDualHeaders($this->technical, $this->delegated))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertUnauthorized()
        ->assertExactJson([
            'code' => 'technical_credential_invalid',
            'message' => 'Technical credential is invalid.',
        ]);
});

test('delegated PAT requires its exact persisted purpose abilities expiry and eligible owner', function (): void {
    $wrongAbility = $this->user->createToken('gateway-mcp', ['mcp:execute', '*'], now()->addHours(23))->plainTextToken;
    $this->withHeaders(gatewayDualHeaders($this->technical, $wrongAbility))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertForbidden()
        ->assertExactJson(['code' => 'delegated_access_denied', 'message' => 'Delegated credential is not authorized.']);

    $wrongName = $this->user->createToken('other-purpose', ['mcp:execute'], now()->addHours(23))->plainTextToken;
    $this->withHeaders(gatewayDualHeaders($this->technical, $wrongName))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertForbidden()
        ->assertExactJson(['code' => 'delegated_access_denied', 'message' => 'Delegated credential is not authorized.']);

    $expired = $this->user->createToken('gateway-mcp', ['mcp:execute'], now()->subSecond())->plainTextToken;
    $this->withHeaders(gatewayDualHeaders($this->technical, $expired))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertUnauthorized();

    $overlong = $this->user->createToken('gateway-mcp', ['mcp:execute'], now()->addHours(25))->plainTextToken;
    $this->withHeaders(gatewayDualHeaders($this->technical, $overlong))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertUnauthorized();

    [$revokedId] = explode('|', $this->delegated, 2);
    Laravel\Sanctum\PersonalAccessToken::query()->findOrFail($revokedId)->delete();
    $this->withHeaders(gatewayDualHeaders($this->technical, $this->delegated))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertUnauthorized();

    $eligibleToken = $this->user->createToken('gateway-mcp', ['mcp:execute'], now()->addHours(23))->plainTextToken;
    $this->user->forceFill(['is_enabled' => false])->save();
    $this->withHeaders(gatewayDualHeaders($this->technical, $eligibleToken))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertForbidden()
        ->assertExactJson(['code' => 'delegated_access_denied', 'message' => 'Delegated credential is not authorized.']);
});

test('technical token rejects wrong abilities and expired or revoked persisted credentials', function (): void {
    $wrong = $this->integration->createToken('technical', ['*', GatewayIntegration::MCP_DISCOVER])->plainTextToken;
    $this->withHeaders(gatewayDualHeaders($wrong, $this->delegated))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertForbidden()
        ->assertExactJson(['code' => 'technical_access_denied', 'message' => 'Technical credential is not authorized.']);

    $expired = $this->integration->createToken('technical', [GatewayIntegration::MCP_DISCOVER], now()->subSecond())->plainTextToken;
    $this->withHeaders(gatewayDualHeaders($expired, $this->delegated))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertUnauthorized()
        ->assertExactJson(['code' => 'technical_credential_invalid', 'message' => 'Technical credential is invalid.']);

    $revoked = $this->integration->createToken('technical', [GatewayIntegration::MCP_DISCOVER]);
    $secret = explode('|', $revoked->plainTextToken, 2)[1];
    $revoked->accessToken->delete();
    $this->withHeaders(gatewayDualHeaders($secret, $this->delegated))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertUnauthorized()
        ->assertExactJson(['code' => 'technical_credential_invalid', 'message' => 'Technical credential is invalid.']);
});

test('cookie and transient user authentication do not replace either persisted credential', function (): void {
    $this->actingAs($this->user)->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertUnauthorized()
        ->assertJsonPath('code', 'technical_credential_invalid');

    $this->withHeaders(['X-Gateway-MCP-Token' => explode('|', $this->technical, 2)[1]])
        ->actingAs($this->user)
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertUnauthorized()
        ->assertJsonPath('code', 'delegated_token_invalid');
});

test('database authentication failures return only the C06 unavailable code and safe message', function (): void {
    $sentinel = 'synthetic-secret-must-not-leak';
    $logged = [];
    Log::listen(static function (MessageLogged $event) use (&$logged): void {
        if (str_starts_with($event->message, 'mcp.')) {
            $logged[] = [$event->message, $event->context];
        }
    });

    DB::connection()->beforeExecuting(static function (string $query) use ($sentinel): void {
        if (str_contains($query, 'personal_access_tokens')) {
            throw new RuntimeException($sentinel);
        }
    });

    $response = $this->withHeaders(gatewayDualHeaders($this->technical, $this->delegated))
        ->postJson('/mcp/dios-vivo', gatewayDualRequest())
        ->assertStatus(503)
        ->assertExactJson([
            'code' => 'authentication_unavailable',
            'message' => 'MCP authentication is temporarily unavailable.',
        ])
        ->assertDontSee($sentinel)
        ->assertDontSee($this->technical)
        ->assertDontSee($this->delegated);

    $correlationId = $response->headers->get('X-Correlation-ID');
    expect($correlationId)->toBeString()
        ->and(Str::isUuid($correlationId))->toBeTrue()
        ->and($logged)->toBe([['mcp.gateway_authentication_failed', [
            'mcp_correlation_id' => $correlationId,
            'code' => 'authentication_unavailable',
        ]]]);
});

test('MCP body limit rejects oversized bytes and accepts exactly the configured maximum', function (): void {
    $headers = [
        'HTTP_X_GATEWAY_MCP_TOKEN' => explode('|', $this->technical, 2)[1],
        'HTTP_AUTHORIZATION' => 'Bearer '.$this->delegated,
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json, text/event-stream',
    ];
    $oversized = $this->call(
        'POST',
        '/mcp/dios-vivo',
        [],
        [],
        [],
        $headers,
        str_repeat(' ', StrictMcpJson::MAX_REQUEST_BYTES + 1),
    );
    $oversized->assertStatus(413)
        ->assertJsonPath('jsonrpc', '2.0')
        ->assertJsonPath('error.code', -32600);

    $body = json_encode(gatewayDualRequest(), JSON_THROW_ON_ERROR);
    $body .= str_repeat(
        ' ',
        StrictMcpJson::MAX_REQUEST_BYTES - strlen($body),
    );
    $this->call('POST', '/mcp/dios-vivo', [], [], [], $headers, $body)->assertOk();
});

test('strict request parsing rejects invalid bodies with the exact pre-dispatch JSON-RPC error', function (string $body, int $code): void {
    $headers = [
        'HTTP_X_GATEWAY_MCP_TOKEN' => explode('|', $this->technical, 2)[1],
        'HTTP_AUTHORIZATION' => 'Bearer '.$this->delegated,
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json, text/event-stream',
    ];
    $this->call('POST', '/mcp/dios-vivo', [], [], [], $headers, $body)
        ->assertBadRequest()
        ->assertExactJson([
            'jsonrpc' => '2.0',
            'id' => null,
            'error' => [
                'code' => $code,
                'message' => $code === -32700
                    ? 'Parse error: Invalid JSON was received by the server.'
                    : 'Invalid Request: The request is not a unique JSON object.',
            ],
        ]);
})->with([
    'duplicate root method' => [
        '{"jsonrpc":"2.0","method":"tools/list","method":"private-method-sentinel","id":1,"params":{}}',
        -32600,
    ],
    'duplicate nested member' => [
        '{"jsonrpc":"2.0","method":"tools/list","id":1,"params":{"_meta":[{"name":"one","name":"two"}]}}',
        -32600,
    ],
    'escaped-equivalent key' => [
        '{"jsonrpc":"2.0","method":"tools/list","id":1,"params":{"name":"one","na\u006de":"two"}}',
        -32600,
    ],
    'malformed JSON' => ['{"jsonrpc":', -32700],
    'scalar root' => ['42', -32600],
    'array root' => ['[]', -32600],
]);

test('strict request parsing accepts the deepest supported request and rejects one additional level', function (): void {
    $headers = [
        'HTTP_X_GATEWAY_MCP_TOKEN' => explode('|', $this->technical, 2)[1],
        'HTTP_AUTHORIZATION' => 'Bearer '.$this->delegated,
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json, text/event-stream',
    ];
    $body = static fn (int $arrays): string => '{"jsonrpc":"2.0","method":"tools/list","id":1,"params":{"_meta":'
        .str_repeat('[', $arrays).'0'.str_repeat(']', $arrays).'}}';
    // PHP's decode limit must exceed the nesting depth; the root and params add two containers.
    $maxArrays = StrictMcpJson::MAX_DEPTH - 3;

    $this->call('POST', '/mcp/dios-vivo', [], [], [], $headers, $body($maxArrays))
        ->assertOk()
        ->assertJsonPath('id', 1)
        ->assertJsonStructure(['result' => ['tools']]);

    $this->call('POST', '/mcp/dios-vivo', [], [], [], $headers, $body($maxArrays + 1))
        ->assertBadRequest()
        ->assertJsonPath('error.code', -32600);
});
