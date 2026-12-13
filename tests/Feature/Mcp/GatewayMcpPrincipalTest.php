<?php

declare(strict_types=1);

use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SeedsRoles;

uses(RefreshDatabase::class, SeedsRoles::class);

beforeEach(function (): void {
    $this->integration = GatewayIntegration::query()->create([
        'project_key' => 'mcp-principal-project',
        'admin_bearer' => 'synthetic-admin-bearer',
    ]);
});

function gatewayMcpRpc(string $method): array
{
    $payload = ['jsonrpc' => '2.0', 'method' => $method];

    return $method === 'notifications/initialized'
        ? $payload
        : $payload + ['id' => 1, 'params' => $method === 'tools/call'
            ? ['name' => 'get_balance', 'arguments' => new stdClass]
            : new stdClass];
}

test('missing, invalid, expired, and revoked PATs cannot discover or call tools', function (string $state): void {
    $path = '/mcp/dios-vivo';
    $issued = $this->integration->createToken(
        'technical',
        [GatewayIntegration::MCP_DISCOVER, GatewayIntegration::MCP_CALL],
        $state === 'expired' ? now()->subMinute() : null,
    );

    if ($state === 'revoked') {
        $this->withToken($issued->plainTextToken)->postJson($path, gatewayMcpRpc('tools/list'))->assertOk();
        $issued->accessToken->delete();
    }

    if ($state !== 'missing') {
        $this->withToken($state === 'invalid' ? $issued->plainTextToken.'incorrect' : $issued->plainTextToken);
    }

    foreach (['tools/list', 'tools/call'] as $method) {
        $this->postJson($path, gatewayMcpRpc($method))
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", error="invalid_token"')
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }
})->with(['missing', 'invalid', 'expired', 'revoked']);

test('a human PAT with both explicit MCP abilities is not a technical principal', function (): void {
    $this->seedRoles();
    $human = $this->createAdminUser('human-mcp@example.test', '12345');
    $token = $human->createToken('human', [GatewayIntegration::MCP_DISCOVER, GatewayIntegration::MCP_CALL]);

    $this->withToken($token->plainTextToken)->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/list'))
        ->assertUnauthorized();
});

test('a first-party transient token cannot authenticate even with a real Gateway bearer supplied', function (): void {
    $this->seedRoles();
    $human = $this->createAdminUser('session-mcp@example.test', '12345');
    $token = $this->integration->createToken('technical', [GatewayIntegration::MCP_DISCOVER]);

    $this->actingAs($human, 'web')->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/list'))
        ->assertUnauthorized();
    $this->withToken($token->plainTextToken)->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/list'))
        ->assertUnauthorized();
});

test('a Sanctum retrieval callback cannot substitute a different persisted PAT for the supplied bearer', function (): void {
    $issued = $this->integration->createToken('technical', [GatewayIntegration::MCP_DISCOVER]);
    $original = Sanctum::$accessTokenRetrievalCallback;
    Sanctum::getAccessTokenFromRequestUsing(fn () => $issued->plainTextToken);

    try {
        $this->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/list'))->assertUnauthorized();
        $this->withToken($issued->plainTextToken.'incorrect')
            ->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/list'))->assertUnauthorized();
        $this->withToken($issued->plainTextToken, 'Basic')
            ->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/list'))->assertUnauthorized();
    } finally {
        Sanctum::getAccessTokenFromRequestUsing($original);
    }
});

test('discovery is separate from tool calls and permits legacy lifecycle messages', function (): void {
    $token = $this->integration->createToken('discovery', [GatewayIntegration::MCP_DISCOVER]);
    $this->withToken($token->plainTextToken);

    $this->postJson('/mcp/dios-vivo', gatewayMcpRpc('notifications/initialized'))->assertNoContent(202);
    $this->postJson('/mcp/dios-vivo', gatewayMcpRpc('ping'))->assertOk();
    $this->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/list'))->assertOk();
    $this->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/call'))
        ->assertForbidden()
        ->assertExactJson(['message' => 'Forbidden.']);

    expect(Auth::getDefaultDriver())->toBe('web')->and(Auth::user())->toBeNull();
});

test('a call-only PAT reaches actor authorization but cannot discover or reach unknown-method handling', function (): void {
    $token = $this->integration->createToken('call', [GatewayIntegration::MCP_CALL]);
    $this->withToken($token->plainTextToken);

    $this->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/call'))
        ->assertForbidden()
        ->assertJsonPath('jsonrpc', '2.0')
        ->assertJsonPath('id', 1)
        ->assertJsonPath('error.code', -32602)
        ->assertJsonPath('error.message', 'MCP actor is not authorized.')
        ->assertJsonMissingPath('result');

    foreach (['initialize', 'notifications/initialized', 'ping', 'tools/list', 'server/does-not-exist'] as $method) {
        $this->postJson('/mcp/dios-vivo', gatewayMcpRpc($method))
            ->assertForbidden()
            ->assertExactJson(['message' => 'Forbidden.']);
    }
});

test('wildcard and unrelated abilities grant neither discovery nor tool calls', function (array $abilities): void {
    $token = $this->integration->createToken('wrong-ability', $abilities);
    $this->withToken($token->plainTextToken);

    foreach (['tools/list', 'tools/call'] as $method) {
        $this->postJson('/mcp/dios-vivo', gatewayMcpRpc($method))->assertForbidden();
    }
})->with([
    'wildcard' => [['*']],
    'wildcard with exact abilities' => [['*', GatewayIntegration::MCP_DISCOVER, GatewayIntegration::MCP_CALL]],
    'unrelated and prefix abilities' => [['admin', 'mcp:*']],
    'no abilities' => [[]],
]);

test('technical authentication and ability denials emit only fixed counter fields', function (): void {
    $logs = new ArrayObject;
    Log::listen(function (MessageLogged $entry) use ($logs): void {
        $logs[] = [$entry->message, $entry->context];
    });
    $private = 'synthetic-private-auth-input';
    $this->withToken($private)->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/list'))
        ->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);

    $pat = $this->integration->createToken('discovery-only', [GatewayIntegration::MCP_DISCOVER])->plainTextToken;
    $this->withToken($pat)->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/call'))
        ->assertForbidden()->assertExactJson(['message' => 'Forbidden.']);

    expect($logs->getArrayCopy())->toHaveCount(2)
        ->and(array_column($logs->getArrayCopy(), 0))->toBe(['mcp.gateway_authentication_failed', 'mcp.gateway_ability_denied']);
    foreach ($logs as [, $context]) {
        expect(array_keys($context))->toBe(['mcp_correlation_id'])
            ->and(Str::isUuid($context['mcp_correlation_id']))->toBeTrue();
    }
    expect($logs[0][1]['mcp_correlation_id'])->not->toBe($logs[1][1]['mcp_correlation_id']);
});

test('the gate forbids SDK-recognized methods outside the tool-only contract', function (string $method): void {
    $token = $this->integration->createToken('technical', [GatewayIntegration::MCP_DISCOVER, GatewayIntegration::MCP_CALL]);

    $this->withToken($token->plainTextToken)
        ->postJson('/mcp/dios-vivo', gatewayMcpRpc($method))
        ->assertForbidden();
})->with([
    'resources/list', 'resources/read', 'resources/templates/list', 'prompts/list', 'prompts/get',
    'completion/complete', 'server/discover', 'subscriptions/listen',
]);

test('a database exception during bearer lookup is redacted and fails closed before SDK dispatch', function (): void {
    $token = $this->integration->createToken('technical', [GatewayIntegration::MCP_DISCOVER])->plainTextToken;
    $logs = new ArrayObject;
    Log::listen(function (MessageLogged $event) use ($logs): void {
        $logs[] = [$event->message, $event->context];
    });
    DB::connection()->beforeExecuting(function (string $query) use ($token): void {
        if (str_contains($query, 'personal_access_tokens')) {
            throw new QueryException('synthetic-connection', $query, [$token], new RuntimeException('synthetic DB failure'));
        }
    });

    $response = $this->withToken($token)->postJson('/mcp/dios-vivo', gatewayMcpRpc('tools/list'))
        ->assertStatus(503)
        ->assertJsonPath('jsonrpc', '2.0')
        ->assertJsonPath('id', null)
        ->assertJsonPath('error.code', -32603)
        ->assertJsonPath('error.message', 'MCP authentication is temporarily unavailable.')
        ->assertDontSee($token)
        ->assertDontSee('personal_access_tokens')
        ->assertDontSee('synthetic DB failure');

    $id = $response->json('error.data.correlation_id');
    expect(Str::isUuid($id))->toBeTrue()
        ->and($logs->getArrayCopy())->toBe([['mcp.gateway_authentication_unavailable', ['mcp_correlation_id' => $id]]]);
});

test('GET and DELETE retain the SDK method-not-allowed responses without authentication', function (): void {
    $this->get('/mcp/dios-vivo')->assertStatus(405)->assertHeader('Allow', 'POST');
    $this->delete('/mcp/dios-vivo')->assertStatus(405)->assertHeader('Allow', 'POST');
});
