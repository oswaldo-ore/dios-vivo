<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class GatewayLoginContextDTO extends BaseDTO
{
    public function __construct(
        public string $project_id,
        public string $integration_id,
        public string $challenge_id,
        public string $channel_identity_id,
        #[SensitiveParameter] public string $challenge,
        public int $received_at = 0,
        public int $expires_at = 0,
    ) {}
}
