<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ReconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppQrResultDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\ChangeWhatsAppConnection;
use App\Modules\Gateway\Application\WhatsApp\Services\RequestWhatsAppQr;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;

final readonly class ReconnectWhatsAppAction
{
    public function __construct(
        private ChangeWhatsAppConnection $connection,
        private GatewayAssistantClient $client,
        private RequestWhatsAppQr $qr,
    ) {}

    public function execute(ReconnectWhatsAppDTO $dto): WhatsAppQrResultDTO
    {
        return $this->connection->withStatus(function (GatewayAssistantConfiguration $configuration, string $scope, WhatsAppAccountStatus $state, ?array $pending): WhatsAppQrResultDTO {
            if ($pending !== null) {
                throw new Failure(Failure::OUTCOME_UNKNOWN);
            }
            if ($state === WhatsAppAccountStatus::Provisioning) {
                throw new Failure(GatewayAssistantException::CONFLICT);
            }
            if ($state !== WhatsAppAccountStatus::Disconnected) {
                return new WhatsAppQrResultDTO(
                    $state === WhatsAppAccountStatus::Connected ? 'already_connected' : 'already_connecting',
                    null,
                );
            }

            $result = $this->connection->attempt(
                $scope, 'reconnect', $state, fn () => $this->qr->imageResult($this->client->reconnect($configuration)),
            );
            $this->connection->acknowledgeReconnect($scope);

            return $result;
        });
    }
}
