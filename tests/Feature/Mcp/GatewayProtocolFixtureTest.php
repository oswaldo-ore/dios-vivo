<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Category;
use App\Models\User;
use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Composer\InstalledVersions;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\Concerns\SeedsRoles;

uses(DatabaseTransactions::class, SeedsRoles::class);

beforeEach(function (): void {
    $this->gatewayProtocol = json_decode(
        file_get_contents(base_path('tests/Fixtures/Mcp/gateway-2025-11-25.json')),
        flags: JSON_THROW_ON_ERROR,
    );
});

afterEach(function (): void {
    Date::setTestNow();
});

it('freezes independently signed Node-compatible bytes and the approved SDK version', function (): void {
    $fixture = $this->gatewayProtocol;
    expect(ltrim(InstalledVersions::getPrettyVersion('laravel/mcp'), 'v'))->toBe($fixture->sdk)
        ->and($fixture->profile)->toBe($fixture->headers->{'MCP-Protocol-Version'});

    $decode = static fn (string $bytes): string => base64_decode(strtr($bytes, '-_', '+/'), true);
    $key = $decode($fixture->fixture->synthetic_assertion_key);
    expect(strlen($key))->toBe(32);

    foreach ($fixture->exchanges as $exchange) {
        if (! isset($exchange->canonical_arguments)) {
            continue;
        }

        // This fixture uses flat ASCII-keyed objects; preserve string bytes and {} independently.
        $arguments = (array) $exchange->request->params->arguments;
        ksort($arguments, SORT_STRING);
        $actual = json_encode((object) $arguments, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS);
        [$version, $payload, $mac] = explode('.', $exchange->request->params->_meta->{'gateway/actor-assertion'});
        $claim = json_decode($decode($payload), flags: JSON_THROW_ON_ERROR);

        expect($version)->toBe('v1')
            ->and($actual)->toBe($exchange->canonical_arguments)
            ->and(hash('sha256', $actual))->toBe($exchange->arguments_sha256)
            ->and($claim->argumentsHash)->toBe($exchange->arguments_sha256)
            ->and($claim->tool)->toBe($exchange->request->params->name)
            ->and($claim->iss)->toBe('gateway')
            ->and($claim->externalSubject)->toBe('dios-vivo:user:'.$fixture->fixture->user_id)
            ->and($claim->iat)->toBe($fixture->fixture->unix_time)
            ->and(Str::isUuid($claim->jti))->toBeTrue()
            ->and($decode($mac))->toBe(hash_hmac('sha256', $version.'.'.$payload, $key, true));
    }
});

it('consumes the frozen exchanges through the stateless canonical SDK route', function (): void {
    $fixture = $this->gatewayProtocol;
    $values = $fixture->fixture;
    $this->seedRoles();
    User::query()->forceCreate([
        'id' => $values->user_id,
        'name' => 'Gateway',
        'last_name' => 'Fixture',
        'email' => 'gateway-wire@example.test',
        'ci' => '914001',
        'telephone' => '00000000',
        'password' => Hash::make('synthetic-fixture-password'),
        'rol_id' => $this->superAdminRol->id,
        'is_enabled' => true,
    ]);
    Category::query()->create(['id' => $values->category_id, 'name' => 'Gateway fixture category']);
    $business = Business::query()->create(['saldo_total' => $values->balance, 'currency' => $values->currency]);
    $integration = GatewayIntegration::query()->create([
        'project_key' => 'wire-fixture-project-key',
        'gateway_project_id' => $values->project_id,
        'admin_bearer' => 'synthetic-admin-bearer',
    ]);
    $token = $integration->createToken('synthetic-gateway-wire', [GatewayIntegration::MCP_DISCOVER, GatewayIntegration::MCP_CALL]);
    [, $secret] = explode('|', $token->plainTextToken, 2);
    // The audited Gateway client rejects Sanctum's id|secret form. The secret alone
    // matches its grammar and Sanctum authenticates it against the same persisted hash.
    $grammar = '/\A[A-Za-z0-9._~+\/-]+=*\z/';
    expect(preg_match($grammar, $secret))->toBe(1)
        ->and(preg_match($grammar, $token->plainTextToken))->toBe(0)
        ->and(strlen($secret))->toBeLessThanOrEqual(8192)
        ->and($token->accessToken->getRawOriginal('token'))->toBe(hash('sha256', $secret));

    config([
        'gateway.mcp.audience' => $values->audience,
        'gateway.mcp.connection_id' => $values->connection_id,
        'gateway.mcp.assertion_key' => $values->synthetic_assertion_key,
    ]);
    Date::setTestNow(Carbon::createFromTimestampUTC($values->unix_time));
    $headers = [
        'HTTP_AUTHORIZATION' => 'Bearer '.$secret,
        'HTTP_ACCEPT' => $fixture->headers->Accept,
        'CONTENT_TYPE' => $fixture->headers->{'Content-Type'},
        'HTTP_MCP_PROTOCOL_VERSION' => $fixture->headers->{'MCP-Protocol-Version'},
    ];
    $logged = new ArrayObject;
    Log::listen(static function (MessageLogged $event) use ($logged): void {
        if ($event->message === 'mcp.request_failed') {
            $logged[] = $event->context;
        }
    });

    $bytes = 0;
    $movementId = null;
    foreach ($fixture->exchanges as $name => $exchange) {
        $wireHeaders = $headers;
        if (! ($exchange->send_protocol_header ?? true)) {
            unset($wireHeaders['HTTP_MCP_PROTOCOL_VERSION']);
        }
        $wireBody = json_encode($exchange->request, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response = $this->call('POST', $fixture->endpoint, [], [], [], $wireHeaders, $wireBody)
            ->assertStatus($exchange->status)
            ->assertHeaderMissing('Mcp-Session-Id');
        $length = strlen($response->getContent());
        expect($length)->toBeLessThanOrEqual($fixture->limits->response_bytes);
        $bytes += $length;

        if ($exchange->response === null) {
            $response->assertNoContent(202);

            continue;
        }

        $response->assertHeader('Content-Type', 'application/json')
            ->assertJson(json_decode(json_encode($exchange->response, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR))
            ->assertDontSee($secret)
            ->assertDontSee($values->synthetic_assertion_key);

        if ($name === 'initialize') {
            expect($response->json('result.capabilities.tools'))->toBeArray();
        } elseif ($name === 'discovery') {
            $tools = $response->json('result.tools');
            expect(array_column($tools, 'name'))->toEqualCanonicalizing($exchange->tool_names)
                ->and($response->json('result.nextCursor'))->toBeNull();
            foreach ($tools as $tool) {
                assertGatewayFixtureSchema($tool['inputSchema'], $fixture->limits->schema_bytes);
                if (isset($tool['outputSchema'])) {
                    assertGatewayFixtureSchema($tool['outputSchema'], $fixture->limits->schema_bytes);
                }
            }
        } elseif ($name === 'read' || $name === 'write') {
            $response->assertJsonPath('result.content.0.type', 'text');
            if ($name === 'write') {
                $movementId = $response->json('result.structuredContent.movement_id');
                expect($movementId)->toMatch('/\A[1-9][0-9]*\z/');
                $response->assertJsonMissingPath('result.structuredContent.description');
            }
        } elseif ($name === 'write_conflict') {
            $response->assertJsonMissingPath('result.structuredContent')
                ->assertDontSee('Aporte sintético');
        } elseif ($exchange->correlation_id ?? null) {
            $id = $response->json('error.data.correlation_id');
            expect($exchange->correlation_id)->toBe('uuid')
                ->and(Str::isUuid($id))->toBeTrue()
                ->and($response->json('error.data'))->toBe(['correlation_id' => $id])
                ->and($logged->getArrayCopy())->toBe([[
                    'mcp_correlation_id' => $id,
                    'jsonrpc_method' => 'tools/call',
                    'error_code' => -32602,
                ]]);
        }
    }

    expect($bytes)->toBeLessThanOrEqual($fixture->limits->total_response_bytes);
    $this->assertDatabaseHas('books', [
        'id' => $movementId, 'user_id' => $values->user_id, 'category_id' => $values->category_id,
        'haber' => '2.50', 'debe' => '0.00', 'saldo' => '2.50',
    ])->assertDatabaseHas('businesses', ['id' => $business->id, 'saldo_total' => '9.70'])
        ->assertDatabaseCount('books', 1)
        ->assertDatabaseCount('mcp_idempotency_records', 1);
    expect(DB::table('mcp_actor_replays')->count())->toBe(3);
});

it('keeps the stateless endpoint closed to non-POST HTTP transport methods', function (): void {
    foreach ($this->gatewayProtocol->unsupported_http_methods as $method => $exchange) {
        $this->call($method, $this->gatewayProtocol->endpoint)
            ->assertStatus($exchange->status)
            ->assertHeader('Allow', $exchange->allow)
            ->assertHeaderMissing('Mcp-Session-Id');
    }
});

function assertGatewayFixtureSchema(array $root, int $bytes): void
{
    // Mirror the audited Gateway's keyword check at schema nodes, not inside
    // the property-name map (e.g. an output field named "id" is not a keyword).
    $unsupported = [
        'pattern', 'patternProperties', '$async', '$id', 'id', '$dynamicRef', '$dynamicAnchor',
        '$recursiveRef', '$recursiveAnchor', '$anchor', '$vocabulary',
    ];
    $maps = ['properties', 'dependentSchemas', 'dependencies', '$defs', 'definitions'];
    $subschemas = [
        'items', 'prefixItems', 'additionalItems', 'contains', 'propertyNames', 'additionalProperties',
        'unevaluatedItems', 'unevaluatedProperties', 'allOf', 'anyOf', 'oneOf', 'not', 'if', 'then', 'else',
    ];
    $visits = 0;
    $visit = static function (mixed $schema, int $depth) use (&$visit, &$visits, $unsupported, $maps, $subschemas): void {
        if (! is_array($schema) || array_is_list($schema)) {
            return;
        }

        expect(++$visits)->toBeLessThanOrEqual(512)->and($depth)->toBeLessThanOrEqual(32)
            ->and(array_intersect(array_keys($schema), $unsupported))->toBe([]);
        if ($depth > 0) {
            expect(array_key_exists('$schema', $schema))->toBeFalse();
        }
        // Our emitted schemas are inline. Disallow refs in this fixed catalog so no targets are skipped.
        expect(array_key_exists('$ref', $schema))->toBeFalse();
        foreach ($maps as $map) {
            foreach ($schema[$map] ?? [] as $child) {
                $visit($child, $depth + 1);
            }
        }
        foreach ($subschemas as $keyword) {
            $child = $schema[$keyword] ?? null;
            foreach (is_array($child) && array_is_list($child) ? $child : [$child] as $entry) {
                $visit($entry, $depth + 1);
            }
        }
    };

    expect($root['type'])->toBe('object')
        ->and(strlen(json_encode($root, JSON_THROW_ON_ERROR)))->toBeLessThanOrEqual($bytes);
    $visit($root, 0);
}
