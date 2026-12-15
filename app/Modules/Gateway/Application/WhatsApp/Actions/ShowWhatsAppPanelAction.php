<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayProjectSettingsClientInterface;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ShowWhatsAppPanelDTO;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;

final readonly class ShowWhatsAppPanelAction
{
    public function __construct(
        private GatewayIntegrationRepositoryInterface $integrations,
        private GatewayProjectSettingsClientInterface $settings,
    ) {}

    public function execute(): ShowWhatsAppPanelDTO
    {
        return ShowWhatsAppPanelDTO::from([
            ...$this->integrations->configurationState(),
            'login' => $this->available($this->settings->readLogin(...)),
            'mcp' => $this->available($this->settings->readMcp(...)),
            'catalog' => $this->available($this->settings->readCatalog(...)),
            'agent' => $this->available($this->settings->readAgent(...)),
        ]);
    }

    private function available(callable $read): ?array
    {
        try {
            return $read();
        } catch (GatewayAssistantException) {
            return null;
        }
    }
}
