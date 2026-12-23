<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayProjectSettingsClientInterface;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ShowWhatsAppPanelDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppPanelMcpSettingsDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppPanelResultDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppStatusResultDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\ChangeWhatsAppConnection;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;

final readonly class ShowWhatsAppPanelAction
{
    public function __construct(
        private GatewayIntegrationRepositoryInterface $integrations,
        private GatewayProjectSettingsClientInterface $settings,
        private ChangeWhatsAppConnection $connection,
    ) {}

    public function execute(ShowWhatsAppPanelDTO $dto): WhatsAppPanelResultDTO
    {
        $tab = $dto->tab;
        $configuration = $this->integrations->configurationState();
        $status = null;
        if ($tab === 'whatsapp' && $configuration['account_selected']) {
            try {
                $status = $this->connection->withStatus(
                    static fn (GatewayAssistantConfiguration $configuration, string $scope, WhatsAppAccountStatus $state, ?array $pending): WhatsAppStatusResultDTO
                        => new WhatsAppStatusResultDTO($state, $pending['operation'] ?? null),
                    readOnly: true,
                );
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
