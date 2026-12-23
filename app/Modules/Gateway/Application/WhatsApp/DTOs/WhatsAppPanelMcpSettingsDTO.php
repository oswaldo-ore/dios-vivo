<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class WhatsAppPanelMcpSettingsDTO extends BaseDTO
{
    public function __construct(
        public ?string $url,
        public bool $credential_configured,
        public string $etag,
    ) {}
}
