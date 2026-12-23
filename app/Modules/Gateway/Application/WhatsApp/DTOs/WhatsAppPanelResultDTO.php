<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class WhatsAppPanelResultDTO extends BaseDTO
{
    public function __construct(
        public bool $configured,
        public bool $account_selected,
        public string $tab,
        public ?WhatsAppStatusResultDTO $status,
        public ?WhatsAppPanelMcpSettingsDTO $mcp,
    ) {}
}
