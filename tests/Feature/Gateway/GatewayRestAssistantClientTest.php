<?php

declare(strict_types=1);

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Infrastructure\Clients\GatewayAssistantResponse;
use App\Modules\Gateway\Infrastructure\Clients\GatewayEndpoint;
use App\Modules\Gateway\Infrastructure\Clients\GatewayRestAssistantClient;
use GuzzleHttp\Psr7\Request as WireRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Symfony\Component\Process\Process;

const ASSISTANT_API = 'https://gateway.example.test/api/v1/channels/accounts';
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

function assistantUrl(string $suffix): string
{
    return ASSISTANT_API.'/'.ASSISTANT_ACCOUNT.'/'.$suffix;
}

function assistantScope(): array
{
    return ['projectId' => 'project-1', 'channelAccountId' => ASSISTANT_ACCOUNT];
}

function assistantAccountMetadata(): array
{
    return ['provider' => 'evolution', 'connectionMethod' => 'qr'];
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
    config([
        'gateway.project_token' => ASSISTANT_SECRET,
        'gateway.origin' => 'https://gateway.example.test',
        'gateway.allowed_hosts' => ['gateway.example.test'],
        'gateway.allowed_ips' => ['192.0.2.17'],
    ]);
});

it('resolves its DI port and sends exactly the six generic account requests', function () {
    $attempts = captureAssistantRestAttempts();
    $scope = assistantScope();
    $created = $scope + [
        'provider' => 'evolution',
        'connectionMethod' => 'qr',
        'status' => 'CONNECTING',
        'connectionGeneration' => 1,
    ];
    $qr = $scope + ['status' => 'CONNECTING', 'qr' => 'opaque;synthetic+qr/= payload', 'expiresAt' => null];
    $renewed = array_replace($qr, ['qr' => 'data:image/png;base64,c3ludGhldGlj', 'expiresAt' => '2026-12-12T00:00:00Z']);
    $status = $scope + ['connectionGeneration' => 1, 'status' => 'CONNECTED'] + assistantAccountMetadata();
    $disconnected = $scope + ['connectionGeneration' => 1, 'status' => 'DISCONNECTED'];
    $reconnected = array_replace($disconnected, ['connectionGeneration' => 2, 'status' => 'CONNECTING']);

    Http::fake([
        ASSISTANT_API => Http::response($created + ['extra' => 'not exposed'], 201),
        assistantUrl('qr') => Http::response($qr, 200, ['Cache-Control' => 'no-store']),
        assistantUrl('qr/renew') => Http::response($renewed, 200, ['Cache-Control' => 'no-store']),
        assistantUrl('status') => Http::response($status),
        assistantUrl('disconnect') => Http::response($disconnected),
        assistantUrl('reconnect') => Http::response($reconnected),
    ]);

    $client = app(GatewayAssistantClient::class);
    $selected = assistantConfig();

    expect($client)->toBeInstanceOf(GatewayRestAssistantClient::class)
        ->and($client->create(assistantConfig(null, null), '+12025550123', ASSISTANT_KEY))->toEqual($created)
        ->and($client->requestQr($selected))->toEqual($qr)
        ->and($client->renewQr($selected))->toEqual($renewed)
        ->and($client->status($selected))->toEqual($status)
        ->and($client->disconnect($selected))->toEqual($disconnected)
        ->and($client->reconnect($selected))->toEqual($reconnected);

    Http::assertSentCount(6);
    $requests = Http::recorded()->pluck(0)->all();
    $targets = [
        ['POST', ASSISTANT_API],
        ['POST', assistantUrl('qr')],
        ['POST', assistantUrl('qr/renew')],
        ['GET', assistantUrl('status')],
        ['POST', assistantUrl('disconnect')],
        ['POST', assistantUrl('reconnect')],
    ];
    $correlations = [];
    foreach ($requests as $index => $request) {
        expect([$request->method(), $request->url()])->toBe($targets[$index])
            ->and($request->header('Authorization'))->toBe(['Bearer '.ASSISTANT_SECRET])
            ->and($request->header('Accept'))->toBe(['application/json'])
            ->and($request->header('Accept-Encoding'))->toBe(['identity'])
            ->and(Str::isUuid($request->header('X-Correlation-ID')[0]))->toBeTrue();

        $correlations[] = $request->header('X-Correlation-ID')[0];
        if ($index === 0) {
            expect($request->data())->toBe(['provider' => 'evolution', 'phoneE164' => '+12025550123'])
                ->and($request->header('Content-Type'))->toBe(['application/json'])
                ->and($request->header('Idempotency-Key'))->toBe([ASSISTANT_KEY]);
        } else {
            expect($request->body())->toBe('')
                ->and($request->hasHeader('Idempotency-Key'))->toBeFalse();
        }
    }
    expect(array_unique($correlations))->toBe($correlations);

    expect($attempts->count())->toBe(6);
    foreach (['create', 'qr', 'qr/renew', 'status', 'disconnect', 'reconnect'] as $index => $operation) {
        expectAssistantRestAttempt($attempts[$index], $operation, 'success', $correlations[$index]);
    }
    expect(json_encode($attempts->getArrayCopy(), JSON_THROW_ON_ERROR))
        ->not->toContain(ASSISTANT_API, ASSISTANT_ACCOUNT, ASSISTANT_KEY, ASSISTANT_SECRET, '+12025550123', $qr['qr'], $renewed['qr'], 'project-1', 'evolution-1', 'assistant-1');
});

it('round-trips the REST configuration while keeping project identity for response binding', function () {
    $configuration = GatewayAssistantConfiguration::from([
        'provider' => 'evolution',
    ]);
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

it('rejects unknown names, missing keys and values of the wrong DTO type', function (Closure $modify, string $exception) {
    $data = [
        'provider' => 'evolution',
    ];

    expect(fn () => GatewayAssistantConfiguration::from($modify($data)))->toThrow($exception);
})->with([
    'unknown name' => [fn (array $data) => $data + ['serverId' => 'foreign'], InvalidArgumentException::class],
    'positional key' => [fn (array $data) => $data + [0 => 'invalid'], InvalidArgumentException::class],
    'missing required key' => [fn (array $data) => array_diff_key($data, ['provider' => true]), InvalidArgumentException::class],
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

it('sends local loopback HTTP requests without DNS pins or redirects', function () {
    $origin = 'http://127.0.0.1:3001';
    $url = $origin.'/api/v1/channels/accounts/'.ASSISTANT_ACCOUNT.'/status';
    config([
        'app.env' => 'local',
        'gateway.origin' => $origin,
        'gateway.allowed_hosts' => [],
        'gateway.allowed_ips' => [],
    ]);
    $status = assistantScope() + ['status' => 'DISCONNECTED', 'connectionGeneration' => 1] + assistantAccountMetadata();
    Http::fake([$url => Http::response($status)]);

    [, $options] = app(GatewayEndpoint::class)->target(ASSISTANT_KEY);
    expect($options)->not->toHaveKey(CURLOPT_RESOLVE)
        ->and($options[CURLOPT_PROXY])->toBe('')
        ->and($options[CURLOPT_FOLLOWLOCATION])->toBeFalse()
        ->and($options[defined('CURLOPT_PROTOCOLS_STR') ? CURLOPT_PROTOCOLS_STR : CURLOPT_PROTOCOLS])
        ->toBe(defined('CURLOPT_PROTOCOLS_STR') ? 'http' : CURLPROTO_HTTP)
        ->and(app(GatewayAssistantClient::class)->status(assistantConfig()))->toEqual($status);
    Http::assertSentCount(1);
});

it('keeps the no-store header on a QR response received through native cURL', function () {
    $body = assistantScope() + ['status' => 'CONNECTING', 'qr' => 'synthetic-qr', 'expiresAt' => null];
    $fixture = new Process([PHP_BINARY, '-r', <<<'PHP'
        $server = stream_socket_server('tcp://127.0.0.1:0');
        echo stream_socket_get_name($server, false), PHP_EOL;
        $connection = stream_socket_accept($server, 5);
        stream_set_timeout($connection, 3);
        while (($line = fgets($connection)) !== false && $line !== "\r\n") {
        }
        $body = $argv[1];
        fwrite($connection, "HTTP/1.1 201 Created\r\nContent-Type: application/json\r\n"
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
        $url = $origin.'/qr';
        $response = $endpoint->transfer(new WireRequest('POST', $url), $url, $options, ASSISTANT_KEY)->wait();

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
        $ok = $request === 'PUT /api/v1/authentication/config HTTP/1.1'
            && ($headers['if-match'] ?? null) === '"login-7"'
            && $body === '{"loginUrl":"https://consumer.example.test/login"}';
        fwrite($connection, 'HTTP/1.1 '.($ok ? '200 OK' : '400 Bad Request')."\r\nContent-Type: application/json\r\n"
            ."ETag: \"login-8\"\r\nConnection: close\r\nContent-Length: ".strlen($body)."\r\n\r\n".$body);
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
        $url = $origin.'/api/v1/authentication/config';
        $request = new WireRequest('PUT', $url, ['Content-Type' => 'application/json', 'If-Match' => '"login-7"'],
            '{"loginUrl":"https://consumer.example.test/login"}');
        $response = $endpoint->transfer($request, $url, $options, ASSISTANT_KEY)->wait();

        expect($response->getStatusCode())->toBe(200)
            ->and($response->getHeader('ETag'))->toBe(['"login-8"']);
    } finally {
        $fixture->stop();
    }
});

it('rejects unsafe origins and missing/non-exact pins before sending Laravel HTTP', function (array $overrides) {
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
    'local loopback HTTP with path' => [['app.env' => 'local', 'gateway.origin' => 'http://127.0.0.1:3001/api']],
    'local loopback HTTP with invalid port' => [['app.env' => 'local', 'gateway.origin' => 'http://127.0.0.1:65536']],
    'userinfo' => [['gateway.origin' => 'https://gateway.example.test@elsewhere.example.test']],
    'unapproved host' => [['gateway.origin' => 'https://elsewhere.example.test']],
    'wildcard host' => [['gateway.allowed_hosts' => ['*.example.test']]],
    'path' => [['gateway.origin' => 'https://gateway.example.test/path']],
    'trailing slash' => [['gateway.origin' => 'https://gateway.example.test/']],
    'query' => [['gateway.origin' => 'https://gateway.example.test?target=test']],
    'fragment' => [['gateway.origin' => 'https://gateway.example.test#test']],
    'escaped hostname' => [['gateway.origin' => 'https://gateway%2eexample.test']],
    'IP literal origin' => [['gateway.origin' => 'https://192.0.2.17', 'gateway.allowed_hosts' => ['192.0.2.17']]],
    'port out of range' => [['gateway.origin' => 'https://gateway.example.test:65536']],
    'no pinned IP' => [['gateway.allowed_ips' => []]],
    'CIDR is not a pin' => [['gateway.allowed_ips' => ['192.0.2.0/24']]],
    'malformed pin cannot fall back to DNS' => [['gateway.allowed_ips' => ['192.0.2.17', 'not-an-ip']]],
]);

it('rejects unsafe scope, headers, and creation inputs before sending HTTP', function (string $method, array $args, string $reason) {
    Http::fake([]);

    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->{$method}(...$args), $reason);
    Http::assertNothingSent();
})->with([
    'account traversal' => ['requestQr', [assistantConfig(account: 'other/qr')], Failure::INVALID_CONFIGURATION],
    'no selected account' => ['reconnect', [assistantConfig(account: null)], Failure::INVALID_CONFIGURATION],
    'unbound account' => ['disconnect', [assistantConfig(project: null)], Failure::INVALID_CONFIGURATION],
    'oversized stored project ID' => ['status', [assistantConfig(project: str_repeat('🌱', 256))], Failure::INVALID_CONFIGURATION],
    'invalid provider' => ['status', [assistantConfig(provider: 'meta')], Failure::INVALID_CONFIGURATION],
    'encoded account traversal' => ['status', [assistantConfig(account: '%2e%2e')], Failure::INVALID_CONFIGURATION],
    'invalid phone' => ['create', [assistantConfig(null, null), '2025550123', ASSISTANT_KEY], Failure::INVALID_REQUEST],
    'too-short phone' => ['create', [assistantConfig(null, null), '+1234567', ASSISTANT_KEY], Failure::INVALID_REQUEST],
    'invalid idempotency key' => ['create', [assistantConfig(null, null), '+12025550123', 'bad'], Failure::INVALID_REQUEST],
]);

it('rejects missing or malformed project tokens before any network request', function (?string $token) {
    Http::fake([]);
    config(['gateway.project_token' => $token]);
    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->status(assistantConfig()), Failure::INVALID_CONFIGURATION);
    Http::assertNothingSent();
})->with([
    'missing' => [null],
    'empty' => [''],
    'below hashable minimum' => ['synthetic-token-too-short'],
    'header injection' => ["bad\r\nX-Injected: yes"],
    'invalid characters' => ['token with spaces'],
    'too long' => [str_repeat('a', 4097)],
]);

it('validates confirmed project/account scope on every selected assistant endpoint', function (string $method, string $suffix, array $override) {
    Http::fake([
        assistantUrl($suffix) => Http::response(array_replace(assistantScope(), [
            'status' => 'CONNECTING',
            'qr' => 'synthetic-qr',
            'expiresAt' => null,
            'connectionGeneration' => 1,
        ] + assistantAccountMetadata(), $override), 200, ['Cache-Control' => 'no-store']),
    ]);

    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->{$method}(assistantConfig()), Failure::INVALID_RESPONSE);
    Http::assertSentCount(1);
})->with([
    'QR / project' => ['requestQr', 'qr', ['projectId' => 'project-2']],
    'renewal / account' => ['renewQr', 'qr/renew', ['channelAccountId' => ASSISTANT_KEY]],
    'status / account' => ['status', 'status', ['channelAccountId' => ASSISTANT_KEY]],
    'disconnect / project' => ['disconnect', 'disconnect', ['projectId' => 'project-2']],
    'reconnect / account' => ['reconnect', 'reconnect', ['channelAccountId' => ASSISTANT_KEY]],
]);

it('rejects creation or reconciliation for a different scope or malformed account metadata', function (array $override) {
    Http::fake([
        ASSISTANT_API => Http::response(array_replace(assistantScope() + [
            'provider' => 'evolution',
            'connectionMethod' => 'qr',
            'status' => 'CONNECTING',
            'connectionGeneration' => 1,
        ], $override)),
    ]);

    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->create(assistantConfig(), '+12025550123', ASSISTANT_KEY), Failure::INVALID_RESPONSE);
    Http::assertSentCount(1);
})->with([
    'provider' => [['provider' => 'meta']],
    'method' => [['connectionMethod' => 'unsafe/method']],
    'status' => [['status' => null]],
    'project' => [['projectId' => 'project-2']],
    'account' => [['channelAccountId' => ASSISTANT_KEY]],
]);

it('accepts a 255-character opaque Unicode project ID without modifying it', function () {
    $project = '/'.str_repeat('🌱', 253).'é';
    $result = array_replace(assistantScope(), ['projectId' => $project]) + [
        'connectionGeneration' => 1,
        'status' => 'CONNECTED',
    ] + assistantAccountMetadata();
    Http::fake([assistantUrl('status') => Http::response($result)]);

    expect(app(GatewayAssistantClient::class)->status(assistantConfig(project: $project)))->toEqual($result);
    Http::assertSentCount(1);
});

it('rejects a creation response whose project ID cannot fit storage', function (string $project) {
    $result = array_replace(assistantScope(), ['projectId' => $project]) + [
        'provider' => 'evolution',
        'connectionMethod' => 'qr',
        'status' => 'CONNECTING',
        'connectionGeneration' => 1,
    ];
    Http::fake([ASSISTANT_API => Http::response($result, 201)]);

    expectAssistantFailure(
        fn () => app(GatewayAssistantClient::class)->create(assistantConfig(null, null), '+12025550123', ASSISTANT_KEY),
        Failure::INVALID_RESPONSE,
    );
    Http::assertSentCount(1);
})->with([
    'oversized ASCII' => [str_repeat('a', 256)],
    'oversized Unicode' => [str_repeat('é', 256)],
]);

it('rejects malformed response field types and states', function (string $method, string $suffix, array $override) {
    Http::fake([
        assistantUrl($suffix) => Http::response(array_replace(assistantScope(), [
            'status' => 'CONNECTING',
            'qr' => 'synthetic-qr',
            'expiresAt' => null,
            'connectionGeneration' => 1,
        ] + assistantAccountMetadata(), $override), 200, ['Cache-Control' => 'no-store']),
    ]);

    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->{$method}(assistantConfig()), Failure::INVALID_RESPONSE);
})->with([
    'numeric string generation' => ['status', 'status', ['connectionGeneration' => '1']],
    'negative generation' => ['status', 'status', ['connectionGeneration' => -1]],
    'unrecognized state' => ['status', 'status', ['status' => 'ready']],
    'wrong status provider' => ['status', 'status', ['provider' => 'meta']],
    'null status method' => ['status', 'status', ['connectionMethod' => null]],
    'null lifecycle status' => ['reconnect', 'reconnect', ['status' => null]],
    'non-string QR' => ['requestQr', 'qr', ['qr' => ['not a string']]],
    'unrecognized QR state' => ['requestQr', 'qr', ['status' => 'invalid-state']],
    'non-string renewed QR state' => ['renewQr', 'qr/renew', ['status' => 1]],
    'non-string expiry' => ['renewQr', 'qr/renew', ['expiresAt' => 42]],
    'invalid date' => ['renewQr', 'qr/renew', ['expiresAt' => '2026-02-30T10:11:12.345Z']],
]);

it('passes through a valid non-QR method on both create and status rather than inferring QR', function () {
    $account = assistantScope() + [
        'provider' => 'evolution',
        'connectionMethod' => 'pairing_code',
        'status' => 'CONNECTING',
        'connectionGeneration' => 2,
    ];
    Http::fake([
        ASSISTANT_API => Http::response($account, 201),
        assistantUrl('status') => Http::response($account),
    ]);

    $client = app(GatewayAssistantClient::class);
    expect($client->create(assistantConfig(null, null), '+12025550123', ASSISTANT_KEY))->toEqual($account)
        ->and($client->status(assistantConfig()))->toEqual($account);
});

it('fails closed if Gateway does not mark the QR response no-store', function () {
    Http::fake([assistantUrl('qr') => Http::response(assistantScope() + [
        'status' => 'CONNECTING', 'qr' => 'synthetic', 'expiresAt' => null,
    ], 200, ['Cache-Control' => 'public'])]);

    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->requestQr(assistantConfig()), Failure::INVALID_RESPONSE);
});

it('accepts a safe non-UUID account identifier as an opaque path segment', function () {
    $account = 'linked-account_01';
    $result = array_replace(assistantScope(), ['channelAccountId' => $account]) + [
        'status' => 'CONNECTED',
        'connectionGeneration' => 0,
    ] + assistantAccountMetadata();
    Http::fake([ASSISTANT_API.'/'.$account.'/status' => Http::response($result)]);

    expect(app(GatewayAssistantClient::class)->status(assistantConfig(account: $account)))->toEqual($result);
});

it('maps failure statuses without exposing remote headers or bodies, following redirects, or replaying mutations', function (int $status, string $reason) {
    $attempts = captureAssistantRestAttempts();
    Http::fake([
        assistantUrl('reconnect') => Http::response(['secret' => ASSISTANT_SECRET], $status, [
            'Location' => 'https://unapproved.example.test/',
        ]),
    ]);

    $failure = expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->reconnect(assistantConfig()), $reason);
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->hasHeader('X-Correlation-ID', $failure->correlation_id));
    expect($attempts->count())->toBe(1);
    expectAssistantRestAttempt($attempts[0], 'reconnect', $reason, $failure->correlation_id);
    expect(json_encode($attempts->getArrayCopy(), JSON_THROW_ON_ERROR))
        ->not->toContain(ASSISTANT_SECRET, 'unapproved.example.test');
})->with([
    [302, Failure::INVALID_RESPONSE],
    [400, Failure::REJECTED],
    [401, Failure::UNAUTHORIZED],
    [403, Failure::UNAUTHORIZED],
    [404, Failure::NOT_FOUND],
    [409, Failure::CONFLICT],
    [422, Failure::REJECTED],
    [429, Failure::RATE_LIMITED],
    [503, Failure::UNAVAILABLE],
]);

it('maps transport failure without replaying a mutation or exposing its cause', function () {
    $logs = captureAssistantRestAttempts();
    $attempts = 0;
    Http::fake([
        ASSISTANT_API => function () use (&$attempts) {
            ++$attempts;

            return Http::failedConnection('Synthetic timeout using '.ASSISTANT_SECRET);
        },
    ]);

    $failure = expectAssistantFailure(
        fn () => app(GatewayAssistantClient::class)->create(assistantConfig(null, null), '+12025550123', ASSISTANT_KEY),
        Failure::UNAVAILABLE,
    );
    expect($attempts)->toBe(1);
    expect($logs->count())->toBe(1);
    expectAssistantRestAttempt($logs[0], 'create', Failure::UNAVAILABLE, $failure->correlation_id);
    expect(json_encode($logs->getArrayCopy(), JSON_THROW_ON_ERROR))
        ->not->toContain(ASSISTANT_SECRET, 'Synthetic timeout', '+12025550123');
});

it('counts locally rejected attempts without dispatching HTTP', function () {
    $attempts = captureAssistantRestAttempts();
    Http::fake([]);

    $failure = expectAssistantFailure(
        fn () => app(GatewayAssistantClient::class)->create(assistantConfig(null, null), '+123', ASSISTANT_KEY),
        Failure::INVALID_REQUEST,
    );

    Http::assertNothingSent();
    expect($attempts->count())->toBe(1);
    expectAssistantRestAttempt($attempts[0], 'create', Failure::INVALID_REQUEST, $failure->correlation_id);
});

it('keeps client results and failures when the logger throws without replaying a request', function () {
    $logger = Mockery::mock(LoggerInterface::class);
    $logger->shouldReceive('info')->with('gateway.rest.attempt', Mockery::type('array'))->twice()
        ->andThrow(new RuntimeException('Synthetic logger failure'));
    $this->app->instance(LoggerInterface::class, $logger);

    $status = assistantScope() + ['connectionGeneration' => 1, 'status' => 'CONNECTED'] + assistantAccountMetadata();
    Http::fake([assistantUrl('status') => Http::sequence()->push($status)->pushStatus(503)]);

    $client = app(GatewayAssistantClient::class);
    expect($client->status(assistantConfig()))->toEqual($status);
    expectAssistantFailure(fn () => $client->status(assistantConfig()), Failure::UNAVAILABLE);
    Http::assertSentCount(2);
});

it('redacts the creation phone from rendered exception traces with trace arguments enabled', function () {
    $phone = '+12025550123';
    Http::fake([ASSISTANT_API => Http::response(assistantScope() + [
        'provider' => 'evolution',
        'connectionMethod' => 'qr',
        'status' => 'CONNECTING',
        'connectionGeneration' => 'wrong type',
    ], 201)]);

    $previous = ini_set('zend.exception_ignore_args', '0');
    try {
        expect($previous)->not->toBeFalse();
        $failure = expectAssistantFailure(
            fn () => app(GatewayAssistantClient::class)->create(assistantConfig(null, null), $phone, ASSISTANT_KEY),
            Failure::INVALID_RESPONSE,
        );
        expect($failure->getTraceAsString())->toContain(SensitiveParameterValue::class)
            ->not->toContain($phone);
        expect($failure->getTrace()[0]['args'][2])->toBeInstanceOf(SensitiveParameterValue::class)
            ->and($failure->getTrace()[1]['args'][1])->toBeInstanceOf(SensitiveParameterValue::class);
        Http::assertSentCount(1);
    } finally {
        if ($previous !== false) {
            ini_set('zend.exception_ignore_args', $previous);
        }
    }
});

it('blocks unmatched requests in Laravel rather than reaching the terminal transport', function () {
    Http::preventStrayRequests()->fake([assistantUrl('status') => Http::response([])]);

    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->reconnect(assistantConfig()), Failure::UNAVAILABLE);
    Http::assertNothingSent();
});

it('rejects malformed JSON and limits actual response bytes regardless of Content-Length', function (string $body, array $headers) {
    Http::fake([
        assistantUrl('status') => Http::response($body, 200, $headers + ['Content-Type' => 'application/json']),
    ]);

    expectAssistantFailure(fn () => app(GatewayAssistantClient::class)->status(assistantConfig()), Failure::INVALID_RESPONSE);
})->with([
    'invalid JSON' => ['{"bad"', []],
    'non-object JSON' => ['[]', []],
    'non-JSON content type' => ['{}', ['Content-Type' => 'text/plain']],
    'unexpected content encoding' => ['{}', ['Content-Encoding' => 'gzip']],
    'overstated length' => ['{}', ['Content-Length' => '262145']],
    'body exceeds cap with no length' => [str_repeat(' ', 262_144).'{}', []],
    'body exceeds cap with forged small length' => [str_repeat(' ', 262_144).'{}', ['Content-Length' => '2']],
    'incorrect length within cap' => ['{}', ['Content-Length' => '1']],
]);

it('aborts the actual transport writer without buffering more than the body cap', function () {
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
