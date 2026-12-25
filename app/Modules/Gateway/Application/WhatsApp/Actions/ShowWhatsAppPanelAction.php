<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayProjectSettingsClientInterface;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ShowWhatsAppPanelDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppPanelMcpSettingsDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppPanelResultDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;

final readonly class ShowWhatsAppPanelAction
{
    public function __construct(
        private GatewayIntegrationRepositoryInterface $integrations,
        private GatewayProjectSettingsClientInterface $settings,
        private GatewayAssistantContext $assistant,
    ) {}

    public function execute(ShowWhatsAppPanelDTO $dto): WhatsAppPanelResultDTO
    {
        $tab = $dto->tab;
        $configuration = $this->integrations->configurationState();
        $status = null;
        if ($tab === 'whatsapp' && $configuration['account_selected']) {
            try {
                $status = $this->assistant->status($this->assistant->selected());
            } catch (GatewayLifecycleException) {
                // Without a verified status, the browser must not offer lifecycle mutations.
            }
        }

        $mcp = null;
        if ($tab === 'mcp') {
            try {
                $settings = $this->settings->readMcp();
                $mcp = new WhatsAppPanelMcpSettingsDTO($settings['url'], $settings['credential_configured'], $settings['etag']);
            } catch (GatewayAssistantException) {
                // Keep instructions visible when Gateway settings are unavailable.
            }
        }

        return new WhatsAppPanelResultDTO(
            configured: $configuration['configured'],
            account_selected: $configuration['account_selected'],
            tab: $tab,
            status: $status,
            mcp: $mcp,
        );
    }
}
