<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\McpIdentity\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

/** Verification input only; do not serialize or log this DTO. */
final readonly class GatewayActorVerificationDTO extends BaseDTO
{
    public function __construct(
        #[SensitiveParameter] public string $assertion,
        #[SensitiveParameter] public string $tool,
        #[SensitiveParameter] public mixed $arguments,
        public string $expected_audience,
        public string $expected_project_id,
        public string $expected_connection_id,
        #[SensitiveParameter] public string $encoded_hmac_key,
        public int $now,
    ) {}
}
