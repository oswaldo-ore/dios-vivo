<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\McpIdentity\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class VerifiedGatewayActorDTO extends BaseDTO
{
    public function __construct(
        public string $external_subject,
        public string $jti,
        public int $expires_at,
        public string $tool,
    ) {}
}
