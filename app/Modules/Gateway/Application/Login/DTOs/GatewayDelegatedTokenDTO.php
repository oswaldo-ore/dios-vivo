<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\DTOs;

use SensitiveParameter;

final readonly class GatewayDelegatedTokenDTO
{
    public function __construct(
        public string $id,
        #[SensitiveParameter] public string $plain_text_token,
        public int $expires_at,
    ) {}
}
