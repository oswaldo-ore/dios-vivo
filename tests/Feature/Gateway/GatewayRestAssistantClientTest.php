<?php

declare(strict_types=1);

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Infrastructure\Clients\GatewayAssistantResponse;
use App\Modules\Gateway\Infrastructure\Clients\GatewayEndpoint;
use App\Modules\Gateway\Infrastructure\Clients\GatewayRestAssistantClient;
use GuzzleHttp\Psr7\Request as WireRequest;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Symfony\Component\Process\Process;

const ASSISTANT_API = 'https://gateway.example.test/api/v1';
const ASSISTANT_ACCOUNT = 'e86720bb-c7b7-40ff-8e0d-bea4994d5680';
const ASSISTANT_KEY = '21d1ffc6-2fd7-4aca-8520-aa4775e1d4ef';
const ASSISTANT_SECRET = 'synthetic-project-token-0123456789abcdef';

function assistantConfig(
    ?string $project = 'project-1',
    ?string $account = ASSISTANT_ACCOUNT,
    string $provider = 'evolution',
): GatewayAssistantConfiguration {
    return new GatewayAssistantConfiguration($provider, $project, $account);
}

function assistantUrl(string $suffix = ''): string
{
    return ASSISTANT_API.'/whatsapp/account'.$suffix;
}

function assistantAccount(string $status = 'CONNECTED', ?string $phone = null): array
{
    return ['id' => ASSISTANT_ACCOUNT, 'status' => $status, 'phoneE164' => $phone];
}

function expectAssistantFailure(Closure $call, string $reason): Failure
{
    try {
        $call();
    } catch (Failure $failure) {
        expect($failure->reason)->toBe($reason)
            ->and($failure->getMessage())->toBe('Gateway assistant request failed.')
            ->and($failure->getPrevious())->toBeNull()
            ->and(Str::isUuid($failure->correlation_id))->toBeTrue()
            ->and((string) $failure)->not->toContain(ASSISTANT_SECRET);

        return $failure;
    }

    throw new LogicException('A safe Gateway failure was expected.');
}

function captureAssistantRestAttempts(): ArrayObject
{
    $attempts = new ArrayObject;
    Log::listen(static function (MessageLogged $event) use ($attempts): void {
        if ($event->message === 'gateway.rest.attempt') {
            $attempts[] = $event->context;
        }
    });

    return $attempts;
}

function expectAssistantRestAttempt(array $context, string $operation, string $outcome, string $correlation): void
{
    expect($context)->toEqual([
        'operation' => $operation,
        'outcome' => $outcome,
        'duration_ms' => $context['duration_ms'],
        'correlation_id' => $correlation,
    ])->and($context['duration_ms'])->toBeInt()->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(60_000);
}

beforeEach(function () {
    Http::preventStrayRequests();
    config([
        'gateway.project_token' => ASSISTANT_SECRET,
        'gateway.origin' => 'https://gateway.example.test',
        'gateway.allowed_hosts' => ['gateway.example.test'],
        'gateway.allowed_ips' => ['192.0.2.17'],
    ]);
});

it('resolves the port and sends the seven exact bodyless project requests', function () {
    $attempts = captureAssistantRestAttempts();
    $identity = ['id' => 'project-1'];
    $created = assistantAccount('PROVISIONING');
    $status = assistantAccount(phone: '+12025550123');
    $qr = ['outcome' => 'qr_available', 'qr' => [
        'code' => 'synthetic-qr', 'base64' => 'data:image/png;base64,c3ludGhldGlj', 'pairingCode' => 'synthetic-pair', 'count' => 1,
    ]];
    $disconnected = ['status' => 'disconnecting'];
    $reconnected = ['outcome' => 'pending'];
    $noStore = ['Cache-Control' => 'private, no-store'];

    // Exact lookup avoids Laravel's URL pattern matching between /account and /accounts.
    Http::fake(fn ($request) => match ($request->url()) {
        ASSISTANT_API.'/integration/project' => Http::response($identity),
        assistantUrl('s') => Http::response(['data' => $created + ['extra' => 'not exposed']], 201),
        assistantUrl() => Http::response(['data' => $created]),
        assistantUrl('/qr') => Http::response($qr, 200, $noStore),
        assistantUrl('/status') => Http::response(['data' => $status]),
        assistantUrl('/disconnect') => Http::response($disconnected),
        assistantUrl('/reconnect') => Http::response($reconnected, 200, $noStore),
        default => throw new LogicException('Unexpected Gateway URL.'),
    });
    $client = app(GatewayAssistantClient::class);
    $unbound = assistantConfig(null, null);
    $selected = assistantConfig();

    expect($client)->toBeInstanceOf(GatewayRestAssistantClient::class)
        ->and($client->projectIdentity($unbound))->toBe($identity)
        ->and($client->create($unbound))->toBe($created)
        ->and($client->account($unbound))->toBe($created)
        ->and($client->requestQr($selected))->toBe($qr)
        ->and($client->status($selected))->toBe($status)
        ->and($client->disconnect($selected))->toBe($disconnected)
        ->and($client->reconnect($selected))->toBe($reconnected);

    $targets = [
        ['projectIdentity', 'GET', ASSISTANT_API.'/integration/project'],
        ['create', 'POST', assistantUrl('s')],
        ['account', 'GET', assistantUrl()],
        ['qr', 'GET', assistantUrl('/qr')],
        ['status', 'GET', assistantUrl('/status')],
        ['disconnect', 'POST', assistantUrl('/disconnect')],
        ['reconnect', 'POST', assistantUrl('/reconnect')],
    ];
    Http::assertSentCount(count($targets));
    expect($attempts->count())->toBe(count($targets));

    $correlations = [];
    foreach (Http::recorded()->pluck(0)->all() as $index => $request) {
        [$operation, $method, $url] = $targets[$index];
        $correlation = $request->header('X-Correlation-ID')[0];
        expect([$request->method(), $request->url()])->toBe([$method, $url])
            ->and($request->header('Authorization'))->toBe(['Bearer '.ASSISTANT_SECRET])
            ->and($request->header('Accept'))->toBe(['application/json'])
            ->and($request->header('Accept-Encoding'))->toBe(['identity'])
            ->and(Str::isUuid($correlation))->toBeTrue()
            ->and($request->body())->toBe('')
            ->and($request->hasHeader('Idempotency-Key'))->toBeFalse();

        expectAssistantRestAttempt($attempts[$index], $operation, 'success', $correlation);
        $correlations[] = $correlation;
    }
    expect(array_unique($correlations))->toBe($correlations);
    expect(json_encode($attempts->getArrayCopy(), JSON_THROW_ON_ERROR))->not->toContain(
        ASSISTANT_API, ASSISTANT_ACCOUNT, ASSISTANT_SECRET, '+12025550123', 'synthetic-qr', 'synthetic-pair', 'project-1',
    );
});

it('round-trips the REST configuration without including credentials', function () {
    $configuration = GatewayAssistantConfiguration::from(['provider' => 'evolution']);
    $data = $configuration->toArray();

    expect($data)->toBe([
        'provider' => 'evolution',
        'gateway_project_id' => null,
        'gateway_account_id' => null,
    ])->and(GatewayAssistantConfiguration::from($data)->toArray())->toBe($data);
    expect(json_encode($configuration, JSON_THROW_ON_ERROR))->not->toContain(ASSISTANT_SECRET)
        ->and(json_encode($data, JSON_THROW_ON_ERROR))->not->toContain(ASSISTANT_SECRET)
        ->and(var_export($data, true))->not->toContain(ASSISTANT_SECRET);
});

it('rejects unknown names, missing keys and values of the wrong configuration type', function (Closure $modify, string $exception) {
    expect(fn () => GatewayAssistantConfiguration::from($modify(['provider' => 'evolution'])))->toThrow($exception);
})->with([
    'unknown key' => [fn (array $data) => $data + ['serverId' => 'foreign'], InvalidArgumentException::class],
    'positional key' => [fn (array $data) => $data + [0 => 'invalid'], InvalidArgumentException::class],
    'missing key' => [fn (array $data) => array_diff_key($data, ['provider' => true]), InvalidArgumentException::class],
    'wrong required type' => [fn (array $data) => array_replace($data, ['provider' => 123]), TypeError::class],
    'wrong optional type' => [fn (array $data) => $data + ['gateway_project_id' => false], TypeError::class],
]);

it('uses only configured IPv4 and IPv6 pins while verifying TLS and disabling proxies and redirects', function () {
    config([
        'gateway.origin' => 'https://gateway.example.test:8443',
        'gateway.allowed_ips' => ['192.0.2.17', '2001:db8::17'],
    ]);

    [$origin, $options] = app(GatewayEndpoint::class)->target(ASSISTANT_KEY);
    expect($origin)->toBe('https://gateway.example.test:8443')
        ->and($options[CURLOPT_RESOLVE])->toBe(['gateway.example.test:8443:192.0.2.17,[2001:db8::17]'])
        ->and($options[CURLOPT_PROXY])->toBe('')
        ->and($options[CURLOPT_FOLLOWLOCATION])->toBeFalse()
        ->and($options[CURLOPT_SSL_VERIFYPEER])->toBeTrue()
        ->and($options[CURLOPT_SSL_VERIFYHOST])->toBe(2)
        ->and($options[CURLOPT_CONNECTTIMEOUT_MS])->toBe(2000)
        ->and($options[CURLOPT_TIMEOUT_MS])->toBe(6000)
        ->and($options[CURLOPT_FRESH_CONNECT])->toBeTrue()
        ->and($options[CURLOPT_FORBID_REUSE])->toBeTrue();
});

it('permits local loopback HTTP without DNS pins or redirects', function () {
    $origin = 'http://127.0.0.1:3001';
    config([
        'app.env' => 'local',
        'gateway.origin' => $origin,
        'gateway.allowed_hosts' => [],
        'gateway.allowed_ips' => [],
    ]);
    Http::fake([$origin.'/api/v1/whatsapp/account/status' => Http::response(['data' => assistantAccount('DISCONNECTED')])]);

    [, $options] = app(GatewayEndpoint::class)->target(ASSISTANT_KEY);
    expect($options)->not->toHaveKey(CURLOPT_RESOLVE)
        ->and($options[CURLOPT_PROXY])->toBe('')
        ->and($options[CURLOPT_FOLLOWLOCATION])->toBeFalse()
        ->and($options[defined('CURLOPT_PROTOCOLS_STR') ? CURLOPT_PROTOCOLS_STR : CURLOPT_PROTOCOLS])
        ->toBe(defined('CURLOPT_PROTOCOLS_STR') ? 'http' : CURLPROTO_HTTP)
        ->and(app(GatewayAssistantClient::class)->status(assistantConfig()))->toBe(assistantAccount('DISCONNECTED'));
    Http::assertSentCount(1);
});

it('keeps the no-store header on a QR response received through native cURL', function () {
    $body = ['outcome' => 'qr_available', 'qr' => ['code' => 'synthetic-qr']];
    $fixture = new Process([PHP_BINARY, '-r', <<<'PHP'
        $server = stream_socket_server('tcp://127.0.0.1:0');
        echo stream_socket_get_name($server, false), PHP_EOL;
        $connection = stream_socket_accept($server, 5);
        stream_set_timeout($connection, 3);
        $request = rtrim(fgets($connection));
        while (($line = fgets($connection)) !== false && $line !== "\r\n") {
        }
        $body = $argv[1];
        $status = $request === 'GET /api/v1/whatsapp/account/qr HTTP/1.1' ? '200 OK' : '400 Bad Request';
        fwrite($connection, "HTTP/1.1 ".$status."\r\nContent-Type: application/json\r\n"
            ."Cache-Control: no-store\r\nConnection: close\r\nContent-Length: ".strlen($body)."\r\n\r\n".$body);
        fclose($connection);
        fclose($server);
        PHP, json_encode($body, JSON_THROW_ON_ERROR)], timeout: 10);

    try {
        $fixture->start();
        expect($fixture->waitUntil(fn (string $type, string $output): bool => str_contains($output, "\n")))->toBeTrue();
        $origin = 'http://'.trim($fixture->getOutput());
        config(['app.env' => 'local', 'gateway.origin' => $origin]);
        $endpoint = app(GatewayEndpoint::class);
        [, $options] = $endpoint->target(ASSISTANT_KEY);
        $url = $origin.'/api/v1/whatsapp/account/qr';
        $response = $endpoint->transfer(new WireRequest('GET', $url), $url, $options, ASSISTANT_KEY)->wait();

        expect(GatewayAssistantResponse::parse($response, assistantConfig(), 'qr', ASSISTANT_KEY))->toEqual($body);
    } finally {
        $fixture->stop();
    }
});

it('sends a settings PUT body and retains the ETag through native cURL', function () {
    $fixture = new Process([PHP_BINARY, '-r', <<<'PHP'
        $server = stream_socket_server('tcp://127.0.0.1:0');
        echo stream_socket_get_name($server, false), PHP_EOL;
        $connection = stream_socket_accept($server, 5);
        stream_set_timeout($connection, 3);
        $request = rtrim(fgets($connection));
        $headers = [];
        while (($line = fgets($connection)) !== false && $line !== "\r\n") {
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower($name)] = trim($value);
        }
        $body = stream_get_contents($connection, (int) ($headers['content-length'] ?? 0));
        $ok = $request === 'PUT /api/v1/mcp/connections HTTP/1.1'
            && ($headers['if-match'] ?? null) === '"mcp-7"'
            && $body === '{"url":"https://consumer.example.test/mcp/dios-vivo"}';
        fwrite($connection, 'HTTP/1.1 '.($ok ? '200 OK' : '400 Bad Request')."\r\nContent-Type: application/json\r\n"
            ."ETag: \"mcp-8\"\r\nConnection: close\r\nContent-Length: ".strlen($body)."\r\n\r\n".$body);
        fclose($connection);
        fclose($server);
        PHP], timeout: 10);

    try {
        $fixture->start();
        expect($fixture->waitUntil(fn (string $type, string $output): bool => str_contains($output, "\n")))->toBeTrue();
        $origin = 'http://'.trim($fixture->getOutput());
        config(['app.env' => 'local', 'gateway.origin' => $origin]);
        $endpoint = app(GatewayEndpoint::class);
        [, $options] = $endpoint->target(ASSISTANT_KEY);
        $url = $origin.'/api/v1/mcp/connections';
        $request = new WireRequest('PUT', $url, ['Content-Type' => 'application/json', 'If-Match' => '"mcp-7"'],
            '{"url":"https://consumer.example.test/mcp/dios-vivo"}');
        $response = $endpoint->transfer($request, $url, $options, ASSISTANT_KEY)->wait();

        expect($response->getStatusCode())->toBe(200)
            ->and($response->getHeader('ETag'))->toBe(['"mcp-8"']);
    } finally {
        $fixture->stop();
    }
});

it('rejects unsafe origins and missing or non-exact pins before HTTP', function (array $overrides) {
    Http::fake([]);
    config($overrides);
    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->status(assistantConfig()), Failure::INVALID_CONFIGURATION);
    Http::assertNothingSent();
})->with([
    'missing origin' => [['gateway.origin' => null]],
    'HTTP' => [['gateway.origin' => 'http://gateway.example.test']],
    'production loopback HTTP' => [['app.env' => 'production', 'gateway.origin' => 'http://127.0.0.1:3001']],
    'staging loopback HTTP' => [['app.env' => 'staging', 'gateway.origin' => 'http://127.0.0.1:3001']],
    'local non-loopback HTTP' => [['app.env' => 'local', 'gateway.origin' => 'http://192.168.0.7:3001']],
    'local loopback with path' => [['app.env' => 'local', 'gateway.origin' => 'http://127.0.0.1:3001/api']],
    'local loopback HTTP with invalid port' => [['app.env' => 'local', 'gateway.origin' => 'http://127.0.0.1:65536']],
    'userinfo' => [['gateway.origin' => 'https://gateway.example.test@elsewhere.example.test']],
    'unapproved host' => [['gateway.origin' => 'https://elsewhere.example.test']],
    'wildcard host' => [['gateway.allowed_hosts' => ['*.example.test']]],
    'path' => [['gateway.origin' => 'https://gateway.example.test/path']],
    'trailing slash' => [['gateway.origin' => 'https://gateway.example.test/']],
    'query' => [['gateway.origin' => 'https://gateway.example.test?target=test']],
    'fragment' => [['gateway.origin' => 'https://gateway.example.test#fragment']],
    'escaped hostname' => [['gateway.origin' => 'https://gateway%2eexample.test']],
    'IP literal origin' => [['gateway.origin' => 'https://192.0.2.17', 'gateway.allowed_hosts' => ['192.0.2.17']]],
    'port out of range' => [['gateway.origin' => 'https://gateway.example.test:65536']],
    'no pinned IP' => [['gateway.allowed_ips' => []]],
    'CIDR' => [['gateway.allowed_ips' => ['192.0.2.0/24']]],
    'malformed pin' => [['gateway.allowed_ips' => ['192.0.2.17', 'not-an-ip']]],
]);

it('rejects unsafe local scope without sending HTTP', function (string $method, string $operation, array $scope) {
    $attempts = captureAssistantRestAttempts();
    Http::fake([]);
    $failure = expectAssistantFailure(
        fn () => app(GatewayAssistantClient::class)->{$method}(assistantConfig(...$scope)),
        Failure::INVALID_CONFIGURATION,
    );
    Http::assertNothingSent();
    expect($attempts->count())->toBe(1);
    expectAssistantRestAttempt($attempts[0], $operation, Failure::INVALID_CONFIGURATION, $failure->correlation_id);
})->with([
    'QR account contains slash' => ['requestQr', 'qr', ['account' => 'other/qr']],
    'reconnect without account' => ['reconnect', 'reconnect', ['account' => null]],
    'disconnect without project' => ['disconnect', 'disconnect', ['project' => null]],
    'oversized project' => ['status', 'status', ['project' => str_repeat('🌱', 256)]],
    'unsupported provider' => ['create', 'create', ['provider' => 'meta']],
    'escaped account' => ['account', 'account', ['account' => '%2e%2e']],
]);

it('rejects missing or malformed project tokens before HTTP', function (?string $token) {
    Http::fake([]);
    config(['gateway.project_token' => $token]);
    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->status(assistantConfig()), Failure::INVALID_CONFIGURATION);
    Http::assertNothingSent();
})->with([
    [null],
    [''],
    ['synthetic-token-too-short'],
    [str_repeat('a', 32)."\r\nX-Injected: yes"],
    [str_repeat('a', 32).' spaces'],
    [str_repeat('a', 4097)],
]);

it('rejects mismatched bound account IDs on account resource responses', function (string $method, string $suffix, int $status) {
    Http::fake([assistantUrl($suffix) => Http::response(['data' => array_replace(assistantAccount(), ['id' => ASSISTANT_KEY])], $status)]);
    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->{$method}(assistantConfig()), Failure::INVALID_RESPONSE);
    Http::assertSentCount(1);
})->with([
    ['create', 's', 201],
    ['account', '', 200],
    ['status', '/status', 200],
]);

it('rejects invalid or mismatched project identity', function (array $response) {
    Http::fake([ASSISTANT_API.'/integration/project' => Http::response($response)]);
    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->projectIdentity(assistantConfig()), Failure::INVALID_RESPONSE);
    Http::assertSentCount(1);
})->with([
    [['id' => 'another-project']],
    [['id' => str_repeat('é', 256)]],
    [['data' => ['id' => 'project-1']]],
    [['id' => 1]],
]);

it('accepts a bounded opaque Unicode project identity without modifying it', function () {
    $identity = ['id' => '/'.str_repeat('🌱', 253).'é'];
    Http::fake([ASSISTANT_API.'/integration/project' => Http::response($identity)]);
    expect(app(GatewayAssistantClient::class)->projectIdentity(assistantConfig(null, null)))->toBe($identity);
    Http::assertSentCount(1);
});

it('rejects incorrect success codes, wrappers, and account field values', function (string $method, string $suffix, int $status, array $body) {
    Http::fake([assistantUrl($suffix) => Http::response($body, $status)]);
    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->{$method}(assistantConfig()), Failure::INVALID_RESPONSE);
    Http::assertSentCount(1);
})->with([
    ['create', 's', 200, ['data' => assistantAccount()]],
    ['status', '/status', 201, ['data' => assistantAccount()]],
    ['status', '/status', 200, assistantAccount()],
    ['status', '/status', 200, ['data' => [assistantAccount()]]],
    ['status', '/status', 200, ['data' => assistantAccount('UNKNOWN')]],
    ['status', '/status', 200, ['data' => assistantAccount(phone: 'not-e164')]],
    ['status', '/status', 200, ['data' => array_diff_key(assistantAccount(), ['phoneE164' => true])]],
    ['disconnect', '/disconnect', 200, ['status' => 'DISCONNECTED']],
]);

it('requires exact unwrapped connection outcomes and no-store for QR and reconnect', function (string $method, string $suffix, array $body, string $cache) {
    Http::fake([assistantUrl($suffix) => Http::response($body, 200, ['Cache-Control' => $cache])]);
    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->{$method}(assistantConfig()), Failure::INVALID_RESPONSE);
    Http::assertSentCount(1);
})->with([
    ['requestQr', '/qr', ['outcome' => 'pending'], 'public'],
    ['reconnect', '/reconnect', ['outcome' => 'already_open'], 'public'],
    ['requestQr', '/qr', ['data' => ['outcome' => 'success']], 'no-store'],
    ['requestQr', '/qr', ['outcome' => 'provisioning'], 'no-store'],
    ['requestQr', '/qr', ['outcome' => 'qr_available', 'qr' => 'invalid'], 'no-store'],
    ['reconnect', '/reconnect', ['outcome' => 'qr_available', 'qr' => ['count' => '1']], 'no-store'],
    ['reconnect', '/reconnect', ['outcome' => 'qr_available', 'qr' => ['code' => 1]], 'no-store'],
]);

it('accepts connection outcomes without fabricating QR, status, or identity', function (string $outcome) {
    Http::fake([assistantUrl('/qr') => Http::response(['outcome' => $outcome], 200, ['Cache-Control' => 'no-store'])]);
    expect(app(GatewayAssistantClient::class)->requestQr(assistantConfig()))->toBe(['outcome' => $outcome]);
    Http::assertSentCount(1);
})->with(['pending', 'already_open', 'success']);

it('maps HTTP failures without following redirects, leaking remote data, or replaying mutations', function (int $status, string $reason) {
    $attempts = captureAssistantRestAttempts();
    Http::fake([assistantUrl('/reconnect') => Http::response(['secret' => ASSISTANT_SECRET], $status, [
        'Location' => 'https://unapproved.example.test/',
    ])]);

    $failure = expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->reconnect(assistantConfig()), $reason);
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->hasHeader('X-Correlation-ID', $failure->correlation_id));
    expect($attempts->count())->toBe(1);
    expectAssistantRestAttempt($attempts[0], 'reconnect', $reason, $failure->correlation_id);
    expect(json_encode($attempts->getArrayCopy(), JSON_THROW_ON_ERROR))->not->toContain(ASSISTANT_SECRET, 'unapproved.example.test');
})->with([
    [302, Failure::INVALID_RESPONSE],
    [400, Failure::REJECTED],
    [401, Failure::UNAUTHORIZED],
    [403, Failure::UNAUTHORIZED],
    [404, Failure::NOT_FOUND],
    [409, Failure::CONFLICT],
    [422, Failure::REJECTED],
    [429, Failure::RATE_LIMITED],
    [502, Failure::PROVIDER_FAILURE],
    [503, Failure::UNAVAILABLE],
]);

it('returns a creation conflict without replaying or doing implicit reconciliation', function () {
    Http::fake([assistantUrl('s') => Http::response([], 409)]);
    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->create(assistantConfig(null, null)), Failure::CONFLICT);
    Http::assertSentCount(1);
});

it('maps transport failure without replaying a mutation or exposing its cause', function () {
    $logs = captureAssistantRestAttempts();
    $attempts = 0;
    Http::fake([
        assistantUrl('s') => function () use (&$attempts) {
            ++$attempts;

            return Http::failedConnection('Synthetic timeout using '.ASSISTANT_SECRET);
        },
    ]);

    $failure = expectAssistantFailure(
        fn () => app(GatewayAssistantClient::class)->create(assistantConfig(null, null)),
        Failure::UNAVAILABLE,
    );
    expect($attempts)->toBe(1)->and($logs->count())->toBe(1);
    expectAssistantRestAttempt($logs[0], 'create', Failure::UNAVAILABLE, $failure->correlation_id);
    expect(json_encode($logs->getArrayCopy(), JSON_THROW_ON_ERROR))->not->toContain(ASSISTANT_SECRET, 'Synthetic timeout');
});

it('keeps client results and failures when the logger throws without replaying requests', function () {
    $logger = Mockery::mock(LoggerInterface::class);
    $logger->shouldReceive('info')->with('gateway.rest.attempt', Mockery::type('array'))->twice()
        ->andThrow(new RuntimeException('Synthetic logger failure'));
    $this->app->instance(LoggerInterface::class, $logger);
    Http::fake([assistantUrl('/status') => Http::sequence()->push(['data' => assistantAccount()])->pushStatus(503)]);

    $client = app(GatewayAssistantClient::class);
    expect($client->status(assistantConfig()))->toBe(assistantAccount());
    expectAssistantFailure(fn () => $client->status(assistantConfig()), Failure::UNAVAILABLE);
    Http::assertSentCount(2);
});

it('blocks unmatched requests before terminal transport', function () {
    Http::fake([assistantUrl('/status') => Http::response([])]);
    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->reconnect(assistantConfig()), Failure::UNAVAILABLE);
    Http::assertNothingSent();
});

it('rejects malformed representations and bounds actual response bytes regardless of Content-Length', function (string $body, array $headers) {
    Http::fake([assistantUrl('/status') => Http::response($body, 200, $headers + ['Content-Type' => 'application/json'])]);
    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->status(assistantConfig()), Failure::INVALID_RESPONSE);
    Http::assertSentCount(1);
})->with([
    'invalid JSON' => ['{"bad"', []],
    'non-object JSON' => ['[]', []],
    'non-JSON type' => [json_encode(['data' => assistantAccount()]), ['Content-Type' => 'text/plain']],
    'unexpected encoding' => [json_encode(['data' => assistantAccount()]), ['Content-Encoding' => 'gzip']],
    'overstated length' => [json_encode(['data' => assistantAccount()]), ['Content-Length' => '262145']],
    'body exceeds cap with no length' => [str_repeat(' ', 262_144).json_encode(['data' => assistantAccount()]), []],
    'body exceeds cap with forged small length' => [str_repeat(' ', 262_144).json_encode(['data' => assistantAccount()]), ['Content-Length' => '2']],
    'incorrect length within cap' => [json_encode(['data' => assistantAccount()]), ['Content-Length' => '1']],
]);

it('aborts the transport writer without buffering more than the body cap', function () {
    $body = '';
    $rejected = false;
    $write = GatewayAssistantResponse::boundedWriter($body, $rejected);

    for ($i = 0; $i < 16; ++$i) {
        expect($write(null, str_repeat('a', 16_384)))->toBe(16_384);
    }
    expect($rejected)->toBeFalse()
        ->and($write(null, 'b'))->toBe(0)
        ->and($rejected)->toBeTrue()
        ->and(strlen($body))->toBe(262_144);
});
