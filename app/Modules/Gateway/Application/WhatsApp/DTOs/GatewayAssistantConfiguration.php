<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\DTOs;

use App\Shared\DTOs\BaseDTO;

/** Server-held data only. Never build this DTO from a browser request. */
final readonly class GatewayAssistantConfiguration extends BaseDTO
{
    public function __construct(
        public string $provider,
        public ?string $gateway_project_id = null,
        public ?string $gateway_account_id = null,
    ) {}
}
