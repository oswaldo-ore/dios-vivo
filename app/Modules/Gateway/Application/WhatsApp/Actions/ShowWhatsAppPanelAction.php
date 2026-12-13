<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\WhatsApp\DTOs\ShowWhatsAppPanelDTO;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;

final readonly class ShowWhatsAppPanelAction
{
    public function __construct(private GatewayIntegrationRepositoryInterface $integrations) {}

    public function execute(): ShowWhatsAppPanelDTO
    {
        return ShowWhatsAppPanelDTO::from($this->integrations->configurationState());
    }
}
