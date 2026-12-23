<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Application\WhatsApp\Services\ChangeWhatsAppConnection;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;

final readonly class DisconnectWhatsAppAction
{
    public function __construct(
        private ChangeWhatsAppConnection $connection,
        private GatewayAssistantClient $client,
    ) {}

    /** @return 'disconnecting'|'already_disconnected' */
    public function execute(DisconnectWhatsAppDTO $dto): string
    {
        return $this->connection->withStatus(function (GatewayAssistantConfiguration $configuration, string $scope, WhatsAppAccountStatus $state, ?array $pending): string {
            if ($pending !== null) {
                throw new Failure(Failure::OUTCOME_UNKNOWN);
            }
            if ($state === WhatsAppAccountStatus::Disconnected) {
                return 'already_disconnected';
            }
            if ($state === WhatsAppAccountStatus::Provisioning) {
                throw new Failure(GatewayAssistantException::CONFLICT);
            }

            $response = $this->connection->attempt($scope, 'disconnect', $state, fn () => $this->client->disconnect($configuration));

            return $response['status'];
        });
    }
}
