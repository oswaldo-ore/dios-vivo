<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\McpIdentity\Services;

use App\Modules\Gateway\Application\McpIdentity\DTOs\GatewayActorVerificationDTO;
use App\Modules\Gateway\Application\McpIdentity\DTOs\VerifiedGatewayActorDTO;
use App\Modules\Gateway\Application\McpIdentity\Exceptions\InvalidGatewayActorAssertion;
use SensitiveParameter;
use stdClass;

final class VerifyGatewayActorAssertion
{
    private const READ = 'finance:read';

    private const WRITE = 'finance:write';

    private const MAX_ASSERTION_BYTES = 12_288;

    private const MAX_PAYLOAD_BYTES = 8192;

    public function __construct(
        private readonly StrictGatewayJson $json,
        private readonly CanonicalGatewayJson $canonicalJson,
    ) {}

    public function execute(#[SensitiveParameter] GatewayActorVerificationDTO $input): VerifiedGatewayActorDTO
    {
        $scope = match ($input->tool) {
            'list_categories', 'get_balance', 'list_movements' => self::READ,
            'register_income', 'register_expense' => self::WRITE,
            default => throw new InvalidGatewayActorAssertion,
        };
        if (! ($input->arguments instanceof stdClass)) {
            throw new InvalidGatewayActorAssertion;
        }

        $claims = $this->authenticatedPayload($input->assertion, $input->encoded_hmac_key);
        if (($claims->iss ?? null) !== 'gateway'
            || ! $this->matchesIdentifier($claims->aud ?? null, $input->expected_audience)
            || ! $this->matchesIdentifier($claims->projectId ?? null, $input->expected_project_id)
            || ! $this->matchesIdentifier($claims->connectionId ?? null, $input->expected_connection_id)
            || ($claims->tool ?? null) !== $input->tool
            || ! $this->nonBlankString($claims->sessionId ?? null)
            || ! $this->nonBlankString($claims->sub ?? null)
            || ! $this->nonBlankString($claims->externalSubject ?? null)
            || ! $this->nonBlankString($claims->executionKey ?? null)
            || ! $this->grantsScope($claims->scopes ?? null, $scope)
            || ! $this->validTimeBounds($claims->iat ?? null, $claims->exp ?? null, $input->now)
            || ! is_string($claims->jti ?? null)
            || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $claims->jti) !== 1) {
            throw new InvalidGatewayActorAssertion;
        }

        if ($scope === self::WRITE && $claims->executionKey !== ($input->arguments->idempotency_key ?? null)) {
            throw new InvalidGatewayActorAssertion;
        }

        $actualHash = hash('sha256', $this->canonicalJson->encode($input->arguments));
        if (! is_string($claims->argumentsHash ?? null) || ! hash_equals($actualHash, $claims->argumentsHash)) {
            throw new InvalidGatewayActorAssertion;
        }

        // An expiry counter must not be driven by unsigned or otherwise invalid assertions.
        if ($claims->exp <= $input->now) {
            throw new InvalidGatewayActorAssertion(InvalidGatewayActorAssertion::EXPIRED);
        }

        return new VerifiedGatewayActorDTO($claims->externalSubject, strtolower($claims->jti), $claims->exp, $input->tool);
    }

    private function authenticatedPayload(
        #[SensitiveParameter] string $assertion,
        #[SensitiveParameter] string $encodedKey,
    ): stdClass {
        if (strlen($assertion) > self::MAX_ASSERTION_BYTES || strlen($encodedKey) !== 43) {
            throw new InvalidGatewayActorAssertion;
        }

        $segments = explode('.', $assertion, 4);
        if (count($segments) !== 3 || $segments[0] !== 'v1' || strlen($segments[2]) !== 43) {
            throw new InvalidGatewayActorAssertion;
        }

        [$version, $encodedPayload, $encodedMac] = $segments;
        $key = $this->decodeBase64Url($encodedKey);
        $mac = $this->decodeBase64Url($encodedMac);
        if (strlen($key) !== 32 || strlen($mac) !== 32
            || ! hash_equals(hash_hmac('sha256', $version.'.'.$encodedPayload, $key, true), $mac)) {
            throw new InvalidGatewayActorAssertion;
        }

        return $this->json->decode($this->decodeBase64Url($encodedPayload), self::MAX_PAYLOAD_BYTES);
    }

    private function decodeBase64Url(#[SensitiveParameter] string $encoded): string
    {
        if (preg_match('/\A[A-Za-z0-9_-]+\z/', $encoded) !== 1) {
            throw new InvalidGatewayActorAssertion;
        }

        $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);
        if ($decoded === false || rtrim(strtr(base64_encode($decoded), '+/', '-_'), '=') !== $encoded) {
            throw new InvalidGatewayActorAssertion;
        }

        return $decoded;
    }

    private function matchesIdentifier(#[SensitiveParameter] mixed $claim, string $expected): bool
    {
        return $this->nonBlankString($claim) && $claim === $expected;
    }

    private function nonBlankString(#[SensitiveParameter] mixed $claim): bool
    {
        return is_string($claim) && trim($claim) !== '';
    }

    private function grantsScope(#[SensitiveParameter] mixed $scopes, string $required): bool
    {
        if (! is_array($scopes) || ! array_is_list($scopes)) {
            return false;
        }

        $seen = [];
        foreach ($scopes as $scope) {
            if (($scope !== self::READ && $scope !== self::WRITE) || isset($seen[$scope])) {
                return false;
            }
            $seen[$scope] = true;
        }

        return isset($seen[$required]);
    }

    private function validTimeBounds(#[SensitiveParameter] mixed $iat, #[SensitiveParameter] mixed $exp, int $now): bool
    {
        $max = CanonicalGatewayJson::MAX_SAFE_INTEGER;

        return is_int($iat) && is_int($exp) && $now >= 0 && $now <= $max
            && $iat > 0 && $iat <= $max && $exp <= $max
            && $iat <= $now + 5 && $exp > $iat && $exp <= $iat + 60;
    }
}
