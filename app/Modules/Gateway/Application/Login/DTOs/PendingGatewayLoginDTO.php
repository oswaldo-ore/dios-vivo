<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\DTOs;

use SensitiveParameter;

final readonly class PendingGatewayLoginDTO
{
    public function __construct(
        public string $project_id,
        public string $integration_id,
        public string $challenge_id,
        public string $channel_identity_id,
        #[SensitiveParameter] public string $challenge,
        public int $received_at,
        public int $expires_at,
        public string $user_id,
        #[SensitiveParameter] public string $delegated_token,
        public string $token_id,
        public int $delegated_token_expires_at,
        #[SensitiveParameter] public string $request_body,
        public int $attempts = 0,
    ) {}
}
