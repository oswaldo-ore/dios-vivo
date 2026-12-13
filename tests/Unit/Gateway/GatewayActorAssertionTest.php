<?php

declare(strict_types=1);

use App\Modules\Gateway\Application\McpIdentity\DTOs\GatewayActorVerificationDTO;
use App\Modules\Gateway\Application\McpIdentity\Exceptions\InvalidGatewayActorAssertion;
use App\Modules\Gateway\Application\McpIdentity\Services\CanonicalGatewayJson;
use App\Modules\Gateway\Application\McpIdentity\Services\StrictGatewayJson;
use App\Modules\Gateway\Application\McpIdentity\Services\VerifyGatewayActorAssertion;

function gatewayAssertionTestBase64Url(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

function gatewayAssertionTestRawKey(): string
{
    return str_repeat("\x1a", 32);
}

function gatewayAssertionTestPayload(array $overrides = []): array
{
    return $overrides + [
        'iss' => 'gateway',
        'aud' => 'https://dios-vivo.example.test/mcp/dios-vivo',
        'projectId' => 'fixture-project',
        'connectionId' => 'fixture-connection',
        'sessionId' => 'opaque-gateway-session',
        'sub' => 'opaque-gateway-user',
        'externalSubject' => 'dios-vivo:user:42',
        'tool' => 'get_balance',
        'scopes' => ['finance:read'],
        'executionKey' => 'fixture-execution',
        'argumentsHash' => hash('sha256', '{}'),
        'iat' => 1_700_000_000,
        'exp' => 1_700_000_060,
        'jti' => 'ed45a65a-8c8d-485a-8176-ce438dfa49f4',
    ];
}

function gatewayAssertionTestSign(array|string $payload): string
{
    $json = is_array($payload) ? json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT) : $payload;
    $signed = 'v1.'.gatewayAssertionTestBase64Url($json);

    return $signed.'.'.gatewayAssertionTestBase64Url(hash_hmac('sha256', $signed, gatewayAssertionTestRawKey(), true));
}

function gatewayAssertionTestInput(string $assertion, array $overrides = []): GatewayActorVerificationDTO
{
    return GatewayActorVerificationDTO::from($overrides + [
        'assertion' => $assertion,
        'tool' => 'get_balance',
        'arguments' => new stdClass,
        'expected_audience' => 'https://dios-vivo.example.test/mcp/dios-vivo',
        'expected_project_id' => 'fixture-project',
        'expected_connection_id' => 'fixture-connection',
        'encoded_hmac_key' => gatewayAssertionTestBase64Url(gatewayAssertionTestRawKey()),
        'now' => 1_700_000_000,
    ]);
}

function gatewayAssertionTestVerifier(): VerifyGatewayActorAssertion
{
    return new VerifyGatewayActorAssertion(new StrictGatewayJson, new CanonicalGatewayJson);
}

function gatewayAssertionTestAlternateEncoding(string $encoded): string
{
    // With 32 bytes, the last character has two unused bits; changing them must not authenticate.
    $base64url = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';

    return substr($encoded, 0, -1).$base64url[strpos($base64url, substr($encoded, -1)) + 1];
}

test('it verifies the original signed bytes and returns only the verified result fields', function (): void {
    $claim = gatewayAssertionTestPayload(['jti' => 'ED45A65A-8C8D-485A-8176-CE438DFA49F4']);
    $verified = gatewayAssertionTestVerifier()->execute(gatewayAssertionTestInput(gatewayAssertionTestSign($claim)));

    expect($verified->toArray())->toBe([
        'external_subject' => 'dios-vivo:user:42',
        'jti' => 'ed45a65a-8c8d-485a-8176-ce438dfa49f4',
        'expires_at' => 1_700_000_060,
        'tool' => 'get_balance',
    ]);
});

test('the three read tools require finance read scope', function (string $tool): void {
    $input = gatewayAssertionTestInput(gatewayAssertionTestSign(gatewayAssertionTestPayload([
        'tool' => $tool,
        'scopes' => ['finance:write', 'finance:read'],
    ])), ['tool' => $tool]);

    expect(gatewayAssertionTestVerifier()->execute($input)->tool)->toBe($tool);
})->with(['list_categories', 'get_balance', 'list_movements']);

test('each write requires finance write scope, the exact argument hash and the idempotency key binding', function (string $tool): void {
    $json = new StrictGatewayJson;
    $arguments = $json->decode('{"idempotency_key":"fixture-key","amount":"12.00"}');
    $claim = gatewayAssertionTestPayload([
        'tool' => $tool,
        'scopes' => ['finance:write'],
        'executionKey' => 'fixture-key',
        'argumentsHash' => hash('sha256', '{"amount":"12.00","idempotency_key":"fixture-key"}'),
    ]);
    $request = ['tool' => $tool, 'arguments' => $arguments];
    $verify = gatewayAssertionTestVerifier();

    expect($verify->execute(gatewayAssertionTestInput(gatewayAssertionTestSign($claim), $request))->tool)->toBe($tool);

    foreach ([
        ['executionKey' => 'wrong-key'],
        ['executionKey' => 123],
        ['scopes' => ['finance:read']],
    ] as $changed) {
        expect(fn () => $verify->execute(gatewayAssertionTestInput(gatewayAssertionTestSign($changed + $claim), $request)))
            ->toThrow(InvalidGatewayActorAssertion::class);
    }

    foreach (['{"idempotency_key":"fixture-key","amount":"12.0"}', '{"amount":"12.00"}'] as $changed) {
        $request['arguments'] = $json->decode($changed);
        expect(fn () => $verify->execute(gatewayAssertionTestInput(gatewayAssertionTestSign($claim), $request)))
            ->toThrow(InvalidGatewayActorAssertion::class);
    }
})->with(['register_income', 'register_expense']);

test('it rejects malformed envelopes and signatures without revealing fixture contents', function (): void {
    $signed = gatewayAssertionTestSign(gatewayAssertionTestPayload());
    [$version, $payload, $mac] = explode('.', $signed);
    $otherPayload = gatewayAssertionTestBase64Url('{"trojan":"fixture-secret"}');
    $tamperedMac = ($mac[0] === 'A' ? 'B' : 'A').substr($mac, 1);

    foreach ([
        '', 'v1', 'v1..'.$mac, "v2.$payload.$mac", "$version.$payload.$mac.extra", "$signed\n",
        "$version.$payload.$mac=", "$version.$otherPayload.$mac", "$version.$payload.$tamperedMac",
        "$version.$payload.".gatewayAssertionTestAlternateEncoding($mac),
        str_repeat('a', 12_289),
        gatewayAssertionTestSign('not-json'),
        gatewayAssertionTestSign('[]'),
        gatewayAssertionTestSign('{"unused":"'.str_repeat('x', 8192).'"}'),
    ] as $malformed) {
        expect(fn () => gatewayAssertionTestVerifier()->execute(gatewayAssertionTestInput($malformed)))
            ->toThrow(InvalidGatewayActorAssertion::class, 'Invalid Gateway actor assertion.');
    }

    foreach ([
        'fixture-secret',
        gatewayAssertionTestBase64Url(str_repeat('x', 32)),
        gatewayAssertionTestAlternateEncoding(gatewayAssertionTestBase64Url(gatewayAssertionTestRawKey())),
    ] as $wrongKey) {
        try {
            gatewayAssertionTestVerifier()->execute(gatewayAssertionTestInput($signed, ['encoded_hmac_key' => $wrongKey]));
            $this->fail('The wrong key authenticated.');
        } catch (InvalidGatewayActorAssertion $exception) {
            expect($exception->getMessage())->toBe('Invalid Gateway actor assertion.')
                ->and($exception->getPrevious())->toBeNull()
                ->and($exception->getTraceAsString())->not->toContain($wrongKey, $signed);
        }
    }
});

test('it rejects wrong claims even when the signature is correct', function (array $overrides): void {
    $input = gatewayAssertionTestInput(gatewayAssertionTestSign(gatewayAssertionTestPayload($overrides)));

    expect(fn () => gatewayAssertionTestVerifier()->execute($input))->toThrow(InvalidGatewayActorAssertion::class);
})->with([
    'issuer' => [['iss' => 'Gateway']],
    'audience exact' => [['aud' => 'https://dios-vivo.example.test/mcp/dios-vivo/']],
    'project' => [['projectId' => 'other-project']],
    'connection' => [['connectionId' => 'other-connection']],
    'session' => [['sessionId' => ' ']],
    'subject' => [['sub' => 42]],
    'external subject' => [['externalSubject' => null]],
    'tool' => [['tool' => 'list_categories']],
    'wrong scope' => [['scopes' => ['finance:write']]],
    'scope object' => [['scopes' => (object) ['0' => 'finance:read']]],
    'scope wildcard' => [['scopes' => ['finance:read', '*']]],
    'scope duplicate' => [['scopes' => ['finance:read', 'finance:read']]],
    'execution key' => [['executionKey' => '']],
    'uppercase hash' => [['argumentsHash' => strtoupper(hash('sha256', '{}'))]],
    'incorrect hash' => [['argumentsHash' => hash('sha256', '[]')]],
    'not a UUID' => [['jti' => 'fixture-jti']],
    'not a random UUID' => [['jti' => '00000000-0000-0000-0000-000000000000']],
]);

test('it rejects missing required claims, unknown tools and non-object arguments', function (): void {
    $verify = gatewayAssertionTestVerifier();
    foreach (array_keys(gatewayAssertionTestPayload()) as $key) {
        $claims = gatewayAssertionTestPayload();
        unset($claims[$key]);
        expect(fn () => $verify->execute(gatewayAssertionTestInput(gatewayAssertionTestSign($claims))))
            ->toThrow(InvalidGatewayActorAssertion::class);
    }

    $assertion = gatewayAssertionTestSign(gatewayAssertionTestPayload());
    foreach ([null, [], '', 1] as $invalid) {
        expect(fn () => $verify->execute(gatewayAssertionTestInput($assertion, ['arguments' => $invalid])))
            ->toThrow(InvalidGatewayActorAssertion::class);
    }

    expect(fn () => $verify->execute(gatewayAssertionTestInput(
        gatewayAssertionTestSign(gatewayAssertionTestPayload(['tool' => 'smoke_test'])),
        ['tool' => 'smoke_test'],
    )))->toThrow(InvalidGatewayActorAssertion::class);
});

test('it enforces clock skew, expiry and signed lifetime without implicit timestamp coercion', function (): void {
    $verify = gatewayAssertionTestVerifier();
    $now = 1_700_000_000;

    foreach ([[$now + 5, $now + 65], [$now - 59, $now + 1], [$now, $now + 1]] as [$iat, $exp]) {
        $input = gatewayAssertionTestInput(gatewayAssertionTestSign(gatewayAssertionTestPayload(['iat' => $iat, 'exp' => $exp])));
        expect($verify->execute($input)->expires_at)->toBe($exp);
    }

    foreach ([
        [$now + 6, $now + 66], [$now - 60, $now], [$now - 62, $now - 2], [$now, $now + 61],
        [$now + 5, $now + 5], [$now + 5, $now + 4],
        [(string) $now, $now + 10], [$now, ($now + 10.5)], [PHP_INT_MAX, PHP_INT_MAX],
    ] as [$iat, $exp]) {
        $input = gatewayAssertionTestInput(gatewayAssertionTestSign(gatewayAssertionTestPayload(['iat' => $iat, 'exp' => $exp])));
        expect(fn () => $verify->execute($input))->toThrow(InvalidGatewayActorAssertion::class);
    }
});

test('canonical arguments match a JS reference vector for key order, Unicode, safe integers and JSON types', function (): void {
    $wire = <<<'JSON'
    {
        "2": 2, "10": 10, "02": 0, "\uE000": "bmp", "\uD83D\uDE00": "supplementary",
        "types": [{}, [], null, true, false, 9007199254740991, -9007199254740991, "/\u2028\u2029", "line\n\t\u0000"],
        "nested": {"z": [3,2,1], "a": "2"}
    }
    JSON;
    $arguments = (new StrictGatewayJson)->decode($wire);
    $encoded = (new CanonicalGatewayJson)->encode($arguments);
    // Reference: Gateway canonicalJson evaluated in Node and then hashed with Node crypto.
    $digest = 'f8357abe1489e4ec6efdca4e2d854c41f9db1400a6edd144904960423fa7ecc9';

    expect(hash('sha256', $encoded))->toBe($digest)
        ->and($encoded)->toContain("\"/\u{2028}\u{2029}\"");

    $claim = gatewayAssertionTestPayload(['argumentsHash' => $digest]);
    $input = gatewayAssertionTestInput(gatewayAssertionTestSign($claim), ['arguments' => $arguments]);
    expect(gatewayAssertionTestVerifier()->execute($input)->tool)->toBe('get_balance');
});

test('strict JSON rejects escaped duplicate keys and malformed or oversized input at any depth', function (): void {
    $json = new StrictGatewayJson;
    foreach ([
        '{"a":1,"\u0061":2}', '{"a":{"a":1,"a":2}}', '{"a":[{"😀":1,"\uD83D\uDE00":2}]}',
        '{"0":1,"\u0030":2}', '[]', '{"a":}', '{"a":1}{}', '{"x":"'.str_repeat('a', StrictGatewayJson::MAX_REQUEST_BYTES).'"}',
        '{"x":'.str_repeat('[', StrictGatewayJson::MAX_DEPTH).'null'.str_repeat(']', StrictGatewayJson::MAX_DEPTH).'}',
    ] as $ambiguous) {
        expect(fn () => $json->decode($ambiguous))->toThrow(InvalidGatewayActorAssertion::class);
    }

    $clean = $json->decode(' { "list" : [ { "key": "escaped: \" \\\\" }, { "key": 2 } ], "object": {}, "0": true, "00": false } ');
    expect($clean->list[0]->key)->toBe('escaped: " \\')
        ->and($clean->list[1]->key)->toBe(2)
        ->and($clean->object)->toBeInstanceOf(stdClass::class)
        ->and($clean->{'0'})->toBeTrue()
        ->and($clean->{'00'})->toBeFalse();

    $payload = json_encode(gatewayAssertionTestPayload(), JSON_THROW_ON_ERROR);
    $duplicate = substr($payload, 0, -1).',"\\u0069ss":"gateway"}';
    expect(fn () => gatewayAssertionTestVerifier()->execute(gatewayAssertionTestInput(gatewayAssertionTestSign($duplicate))))
        ->toThrow(InvalidGatewayActorAssertion::class);
});

test('canonicalization rejects floats and unsafe integers rather than hashing changed values', function (): void {
    $json = new StrictGatewayJson;
    $canonical = new CanonicalGatewayJson;
    foreach (['1.0', '0.25', '1e0', '1e400', '9007199254740992', '-9007199254740992', '9223372036854775808'] as $number) {
        $value = $json->decode('{"n":'.$number.'}');
        expect(fn () => $canonical->encode($value))->toThrow(InvalidGatewayActorAssertion::class);
    }

    expect($canonical->encode($json->decode('{"n":-0}')))->toBe('{"n":0}');
});
