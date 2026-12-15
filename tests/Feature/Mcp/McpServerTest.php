<?php

declare(strict_types=1);

use App\Mcp\Presentation\Middleware\CorrelateMcpErrors;
use App\Mcp\Presentation\Servers\McpServer;
use App\Mcp\Presentation\Tools\Finance\CreateCategoryTool;
use App\Mcp\Presentation\Tools\Finance\GetBalanceTool;
use App\Mcp\Presentation\Tools\Finance\ListCategoriesTool;
use App\Mcp\Presentation\Tools\Finance\ListMovementsTool;
use App\Mcp\Presentation\Tools\Finance\RegisterExpenseTool;
use App\Mcp\Presentation\Tools\Finance\RegisterIncomeTool;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\Concerns\SeedsRoles;

uses(RefreshDatabase::class, SeedsRoles::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->integration = GatewayIntegration::query()->create([
        'gateway_project_id' => '7c6428cc-7e33-4e72-9e9d-a5386a9a7b33',
    ]);
    $this->financeUser = $this->createAdminUser('mcp-server@example.test');
    $this->technicalSecret = explode('|', $this->integration->createToken('mcp-feature-test', [
        GatewayIntegration::MCP_DISCOVER,
        GatewayIntegration::MCP_CALL,
    ])->plainTextToken, 2)[1];
    $this->delegatedPat = $this->financeUser->createToken('gateway-mcp', ['mcp:execute'], now()->addHours(23))->plainTextToken;
});

function mcpRequest(string $method, int $id, ?array $params = null): array
{
    return [
        'jsonrpc' => '2.0',
        'method' => $method,
        'id' => $id,
        'params' => $params ?? ($method === 'initialize' ? [
            'protocolVersion' => '2025-11-25',
            'capabilities' => new stdClass,
            'clientInfo' => ['name' => 'feature-test', 'version' => '1.0.0'],
        ] : new stdClass),
    ];
}

test('MCP endpoint rejects guests', function (): void {
    $this->postJson('/mcp/dios-vivo', mcpRequest('initialize', 1))
        ->assertUnauthorized();
});

test('dual credentials can initialize and discover exactly the six finance tools', function (): void {
    $headers = [
        'Authorization' => 'Bearer '.$this->delegatedPat,
        'X-Gateway-MCP-Token' => $this->technicalSecret,
        'Accept' => 'application/json, text/event-stream',
        'Content-Type' => 'application/json',
        'MCP-Protocol-Version' => '2025-11-25',
    ];

    $initialize = $this->call('POST', '/mcp/dios-vivo', [], [], [], [
        'HTTP_AUTHORIZATION' => $headers['Authorization'],
        'HTTP_X_GATEWAY_MCP_TOKEN' => $headers['X-Gateway-MCP-Token'],
        'HTTP_ACCEPT' => $headers['Accept'],
        'CONTENT_TYPE' => $headers['Content-Type'],
        'HTTP_MCP_PROTOCOL_VERSION' => $headers['MCP-Protocol-Version'],
    ], json_encode(mcpRequest('initialize', 1), JSON_THROW_ON_ERROR));

    $initialize->assertOk()
        ->assertJsonPath('jsonrpc', '2.0')
        ->assertJsonPath('id', 1)
        ->assertJsonPath('result.protocolVersion', '2025-11-25')
        ->assertJsonPath('result.serverInfo.name', 'Dios Vivo')
        ->assertJsonPath('result.serverInfo.version', '1.0.0')
        ->assertJsonPath('result.instructions', 'Authenticated MCP access to Dios Vivo. Only explicitly registered tools are available.');

    $list = $this->call('POST', '/mcp/dios-vivo', [], [], [], [
        'HTTP_AUTHORIZATION' => $headers['Authorization'],
        'HTTP_X_GATEWAY_MCP_TOKEN' => $headers['X-Gateway-MCP-Token'],
        'HTTP_ACCEPT' => $headers['Accept'],
        'CONTENT_TYPE' => $headers['Content-Type'],
        'HTTP_MCP_PROTOCOL_VERSION' => $headers['MCP-Protocol-Version'],
    ], json_encode(mcpRequest('tools/list', 2), JSON_THROW_ON_ERROR));

    $list->assertOk()
        ->assertJsonPath('jsonrpc', '2.0')
        ->assertJsonPath('id', 2)
        ->assertJsonCount(6, 'result.tools');
    $names = array_column($list->json('result.tools'), 'name');
    sort($names, SORT_STRING);
    expect($names)->toBe(['create_category', 'get_balance', 'list_categories', 'list_movements', 'register_expense', 'register_income']);
});

test('the MCP SDK registers each finance tool class', function (): void {
    McpServer::actingAs($this->integration)->tools()->assertRegistered([
        ListCategoriesTool::class,
        CreateCategoryTool::class,
        GetBalanceTool::class,
        ListMovementsTool::class,
        RegisterIncomeTool::class,
        RegisterExpenseTool::class,
    ]);
});

test('an unknown MCP method returns a correlated protocol error without internals', function (): void {
    $logs = captureMcpLogs();
    $response = $this->call('POST', '/mcp/dios-vivo', [], [], [], [
        'HTTP_AUTHORIZATION' => 'Bearer '.$this->delegatedPat,
        'HTTP_X_GATEWAY_MCP_TOKEN' => $this->technicalSecret,
        'HTTP_ACCEPT' => 'application/json, text/event-stream',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_MCP_PROTOCOL_VERSION' => '2025-11-25',
    ], json_encode(mcpRequest('server/does-not-exist', 3), JSON_THROW_ON_ERROR));

    $response->assertStatus(404)
        ->assertJsonPath('jsonrpc', '2.0')
        ->assertJsonPath('id', 3)
        ->assertJsonPath('error.code', -32601)
        ->assertJsonPath('error.message', 'The method [server/does-not-exist] was not found.');

    expect(Str::isUuid($response->json('error.data.correlation_id')))->toBeTrue()
        ->and($response->json('error.message'))->toBe('The method [server/does-not-exist] was not found.');

    expectNoExposedInternals($response->getContent(), $this->delegatedPat);
    expectRedactedMcpFailureLog($logs, $this->delegatedPat, 'unknown', -32601);
});

test('an escaped MCP exception returns a generic correlated error', function (): void {
    $logs = captureMcpLogs();
    $token = 'secret-token-value';
    $request = Request::create(
        '/mcp/dios-vivo',
        'POST',
        server: [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'CONTENT_TYPE' => 'application/json',
        ],
        content: json_encode([
            'jsonrpc' => '2.0',
            'id' => 9,
            'method' => 'tools/call',
        ], JSON_THROW_ON_ERROR),
    );

    $response = (new CorrelateMcpErrors)->handle($request, function () use ($token): void {
        throw new RuntimeException('failure token='.$token.' in /var/www/html/vendor/laravel/mcp/src/Server.php');
    });

    expect($response->getStatusCode())->toBe(200);

    $payload = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    expect($payload['jsonrpc'])->toBe('2.0')
        ->and($payload['id'])->toBe(9)
        ->and($payload['error']['code'])->toBe(-32603)
        ->and($payload['error']['message'])->toBe('Something went wrong while processing the request.')
        ->and(Str::isUuid($payload['error']['data']['correlation_id']))->toBeTrue();

    expectNoExposedInternals($response->getContent(), $token);
    expectRedactedMcpFailureLog($logs, $token, 'tools/call', -32603);
});

/**
 * @return ArrayObject<int, array{message: string, context: array<string, mixed>}>
 */
function captureMcpLogs(): ArrayObject
{
    $logs = new ArrayObject;

    Log::listen(function (MessageLogged $event) use ($logs): void {
        $logs[] = ['message' => (string) $event->message, 'context' => $event->context];
    });

    return $logs;
}

function expectNoExposedInternals(string $body, string $secret): void
{
    expect($body)
        ->not->toContain($secret)
        ->not->toContain('vendor/')
        ->not->toContain('Stack trace')
        ->not->toContain('#0');
}

function expectRedactedMcpFailureLog(ArrayObject $logs, string $secret, string $method, int $code): void
{
    $entries = $logs->getArrayCopy();
    $failure = null;

    foreach ($entries as $entry) {
        $message = $entry['message'];
        $context = $entry['context'];
        $encoded = json_encode($context, JSON_THROW_ON_ERROR);

        expect($message)->not->toContain($secret)
            ->and($encoded)->not->toContain($secret)
            ->and($encoded)->not->toContain('Bearer')
            ->and($encoded)->not->toContain('vendor/');

        if ($message === 'mcp.request_failed') {
            $failure = $entry;
        }
    }

    expect($failure)->not->toBeNull();

    $context = $failure['context'];
    expect($context['jsonrpc_method'] ?? null)->toBe($method)
        ->and($context['error_code'] ?? null)->toBe($code)
        ->and(Str::isUuid($context['mcp_correlation_id'] ?? ''))->toBeTrue();
}
