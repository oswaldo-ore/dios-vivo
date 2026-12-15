<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\DTOs;

use SensitiveParameter;

final readonly class GatewayLoginCallbackDTO
{
    public function __construct(
        public string $project_id,
        public string $integration_id,
        public string $challenge_id,
        public string $channel_identity_id,
        #[SensitiveParameter] public string $challenge,
        public string $external_subject,
        #[SensitiveParameter] public string $delegated_token,
        public int $delegated_token_expires_at,
    ) {}
}
