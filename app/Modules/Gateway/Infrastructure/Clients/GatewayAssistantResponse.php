<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Clients;

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;
use Closure;
use JsonException;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;
use stdClass;

/** Maps only integration and WhatsApp contract fields; no raw body or headers escape. */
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
        if ($status !== ($operation === 'create' ? 201 : 200)) {
            throw new Failure(match (true) {
                $status === 401 || $status === 403 => Failure::UNAUTHORIZED,
                $status === 404 => Failure::NOT_FOUND,
                $status === 409 => Failure::CONFLICT,
                $status === 429 => Failure::RATE_LIMITED,
                $status >= 400 && $status < 500 => Failure::REJECTED,
                $status === 502 => Failure::PROVIDER_FAILURE,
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

        if (in_array($operation, ['qr', 'reconnect'], true)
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
        if (!$fields instanceof stdClass) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        return match ($operation) {
            'projectIdentity' => self::projectIdentity($fields, $configuration, $correlation),
            'create', 'account', 'status' => self::accountStatus($fields->data ?? null, $configuration, $correlation),
            'qr', 'reconnect' => self::connection($fields, $correlation),
            'disconnect' => ($fields->status ?? null) === 'disconnecting'
                ? ['status' => 'disconnecting']
                : throw new Failure(Failure::INVALID_RESPONSE, $correlation),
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

    private static function projectIdentity(
        #[SensitiveParameter] stdClass $fields,
        GatewayAssistantConfiguration $configuration,
        string $correlation,
    ): array {
        $id = $fields->id ?? null;
        if (!self::isProjectId($id)
            || ($configuration->gateway_project_id !== null && $id !== $configuration->gateway_project_id)) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        return ['id' => $id];
    }

    private static function accountStatus(
        #[SensitiveParameter] mixed $fields,
        GatewayAssistantConfiguration $configuration,
        string $correlation,
    ): array {
        if (!$fields instanceof stdClass
            || !self::isAccountId($fields->id ?? null)
            || ($configuration->gateway_account_id !== null && $fields->id !== $configuration->gateway_account_id)
            || !is_string($fields->status ?? null)
            || WhatsAppAccountStatus::tryFrom($fields->status) === null
            || !property_exists($fields, 'phoneE164')
            || ($fields->phoneE164 !== null && (!is_string($fields->phoneE164)
                || !preg_match('/\A\+[1-9][0-9]{1,14}\z/', $fields->phoneE164)))) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        return [
            'id' => $fields->id,
            'status' => $fields->status,
            'phoneE164' => $fields->phoneE164,
        ];
    }

    private static function connection(#[SensitiveParameter] stdClass $fields, string $correlation): array
    {
        if (!in_array($fields->outcome ?? null, ['qr_available', 'pending', 'already_open', 'success'], true)) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        $result = ['outcome' => $fields->outcome];
        if (!property_exists($fields, 'qr')) {
            return $result;
        }
        if (!$fields->qr instanceof stdClass) {
            throw new Failure(Failure::INVALID_RESPONSE, $correlation);
        }

        $qr = [];
        foreach (['code', 'base64', 'pairingCode', 'count'] as $field) {
            if (property_exists($fields->qr, $field)) {
                $value = $fields->qr->{$field};
                if ($field === 'count' ? !is_int($value) || $value < 0 : !is_string($value)) {
                    throw new Failure(Failure::INVALID_RESPONSE, $correlation);
                }
                $qr[$field] = $value;
            }
        }

        return $result + ['qr' => $qr];
    }
}
