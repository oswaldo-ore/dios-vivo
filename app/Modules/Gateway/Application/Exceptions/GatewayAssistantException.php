<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Exceptions;

use RuntimeException;

final class GatewayAssistantException extends RuntimeException
{
    public const INVALID_CONFIGURATION = 'invalid_configuration';
    public const INVALID_REQUEST = 'invalid_request';
    public const INVALID_RESPONSE = 'invalid_response';
    public const UNAUTHORIZED = 'unauthorized';
    public const NOT_FOUND = 'not_found';
    public const CONFLICT = 'conflict';
    public const RATE_LIMITED = 'rate_limited';
    public const REJECTED = 'rejected';
    public const PROVIDER_FAILURE = 'provider_failure';
    public const UNAVAILABLE = 'unavailable';

    public function __construct(
        public readonly string $reason,
        public readonly ?string $correlation_id = null,
    ) {
        parent::__construct('Gateway assistant request failed.');
    }
}
