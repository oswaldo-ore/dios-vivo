<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Clients;

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use Closure;
use DateTimeImmutable;
use JsonException;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;

/** Maps only account contract fields; no remote error, raw body or headers escape. */
final class GatewayAssistantResponse
{
    private const MAX_BODY_BYTES = 262_144;

    // Match the gateway_project_id VARCHAR(255) without normalizing the opaque value.
    private const MAX_PROJECT_ID_CHARS = 255;

    /** cURL aborts the transfer on a short write, before the chunk is stored. */
    public static function boundedWriter(string &$body, bool &$rejected): Closure
    {
        return static function ($handle, #[SensitiveParameter] string $chunk) use (&$body, &$rejected): int {
            $length = strlen($chunk);
            if ($length > self::MAX_BODY_BYTES - strlen($body)) {
                $rejected = true;

                return 0;
            }

            $body .= $chunk;

            return $length;
        };
    }

    public static function parse(
        #[SensitiveParameter] ResponseInterface $response,
        GatewayAssistantConfiguration $configuration,
        string $operation,
        string $correlation,
    ): array {
        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            throw new Failure(match (true) {
                $status === 401 || $status === 403 => Failure::UNAUTHORIZED,
                $status === 404 => Failure::NOT_FOUND,
                $status === 409 => Failure::CONFLICT,
                $status === 429 => Failure::RATE_LIMITED,
                $status >= 400 && $status < 500 => Failure::REJECTED,
                $status >= 500 => Failure::UNAVAILABLE,
                default => Failure::INVALID_RESPONSE,
            }, $correlation);
        }

        $length = $response->getHeaderLine('Content-Length');
        $content_type = strtolower(trim(explode(';', $response->getHeaderLine('Content-Type'), 2)[0]));
        $encoding = strtolower($response->getHeaderLine('Content-Encoding'));
        if ($content_type !== 'application/json'
            || !in_array($encoding, ['', 'identity'], true)
            || ($response->hasHeader('Content-Length') && (!ctype_digit($length) || (int) $length > self::MAX_BODY_BYTES))) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        if (in_array($operation, ['qr', 'qr/renew'], true)
            && !in_array('no-store', array_map('trim', explode(',', strtolower($response->getHeaderLine('Cache-Control')))), true)) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        $stream = $response->getBody();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        $body = '';
        while (!$stream->eof()) {
            $chunk = $stream->read(min(8192, self::MAX_BODY_BYTES + 1 - strlen($body)));
            $body .= $chunk;
            if ($chunk === '' || strlen($body) > self::MAX_BODY_BYTES) {
                throw new Failure(Failure::INVALID_RESPONSE, $correlation);
            }
        }

        if ($response->hasHeader('Content-Length') && (int) $length !== strlen($body)) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        try {
            $fields = json_decode($body, false, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }
        if (!is_object($fields)) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        $fields = (array) $fields;
        $project = $fields['projectId'] ?? null;
        $account = $fields['channelAccountId'] ?? null;
        if (!self::isProjectId($project)
            || !self::isAccountId($account)
            || ($configuration->gateway_project_id !== null && $project !== $configuration->gateway_project_id)
            || ($configuration->gateway_account_id !== null && $account !== $configuration->gateway_account_id)) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        $scope = [
            'projectId' => $project,
            'channelAccountId' => $account,
        ];

        return match ($operation) {
            'create', 'status' => $scope + self::accountStatus($fields, $configuration, $correlation),
            'qr', 'qr/renew' => $scope + self::qr($fields, $correlation),
            'disconnect', 'reconnect' => $scope + self::connection($fields, $correlation),
            default => throw new Failure(Failure::INVALID_REQUEST, $correlation),
        };
    }

    public static function isUuid(string $value): bool
    {
        return preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $value) === 1;
    }

    /** @phpstan-assert-if-true string $value */
    public static function isAccountId(mixed $value): bool
    {
        // An opaque, storage-bounded identifier safe as a single literal path segment.
        return is_string($value) && preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._~-]{0,254}\z/', $value) === 1;
    }

    /** @phpstan-assert-if-true string $value */
    public static function isProjectId(mixed $value): bool
    {
        return is_string($value)
            && strlen($value) <= self::MAX_PROJECT_ID_CHARS * 4
            && trim($value) !== ''
            && mb_check_encoding($value, 'UTF-8')
            && mb_strlen($value, 'UTF-8') <= self::MAX_PROJECT_ID_CHARS
            && !preg_match('/[\x00-\x1f\x7f]/', $value);
    }

    private static function accountStatus(
        #[SensitiveParameter] array $fields,
        GatewayAssistantConfiguration $configuration,
        string $correlation,
    ): array {
        $method = $fields['connectionMethod'] ?? null;
        if (($fields['provider'] ?? null) !== $configuration->provider
            || !is_string($method) || !preg_match('/\A[a-z][a-z0-9_-]{0,31}\z/', $method)) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        return self::connection($fields, $correlation) + [
            'provider' => $configuration->provider,
            'connectionMethod' => $method,
        ];
    }

    private static function qr(#[SensitiveParameter] array $fields, string $correlation): array
    {
        if (!is_string($fields['qr'] ?? null) || $fields['qr'] === '' || !array_key_exists('expiresAt', $fields)) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        return [
            'status' => self::connectionState($fields['status'] ?? null, $correlation),
            'qr' => $fields['qr'],
            'expiresAt' => self::expiry($fields['expiresAt'], $correlation),
        ];
    }

    private static function connection(#[SensitiveParameter] array $fields, string $correlation): array
    {
        return [
            'connectionGeneration' => self::generation($fields, $correlation),
            'status' => self::connectionState($fields['status'] ?? null, $correlation),
        ];
    }

    /** @return 'CONNECTED'|'CONNECTING'|'DISCONNECTED'|'UNKNOWN' */
    private static function connectionState(#[SensitiveParameter] mixed $state, string $correlation): string
    {
        return match ($state) {
            'CONNECTED', 'CONNECTING', 'DISCONNECTED', 'UNKNOWN' => $state,
            default => throw new Failure(Failure::INVALID_RESPONSE, $correlation),
        };
    }

    private static function generation(#[SensitiveParameter] array $fields, string $correlation): int
    {
        $generation = $fields['connectionGeneration'] ?? null;
        if (!is_int($generation) || $generation < 0) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        return $generation;
    }

    private static function expiry(#[SensitiveParameter] mixed $value, string $correlation): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_string($value) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T(?:[01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9](?:\.[0-9]{1,9})?(?:Z|[+-](?:[01][0-9]|2[0-3]):[0-5][0-9])\z/', $value)) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        new DateTimeImmutable($value);
        if (DateTimeImmutable::getLastErrors() !== false) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        return $value;
    }
}
