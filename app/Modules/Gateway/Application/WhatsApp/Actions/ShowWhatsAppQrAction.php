<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppQrResultDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\ChangeWhatsAppConnection;
use App\Modules\Gateway\Application\WhatsApp\Services\RequestWhatsAppQr;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;

final readonly class ShowWhatsAppQrAction
{
    public function __construct(
        private ChangeWhatsAppConnection $connection,
        private GatewayAssistantClient $client,
        private RequestWhatsAppQr $qr,
    ) {}

    public function execute(): WhatsAppQrResultDTO
    {
        return $this->connection->withStatus(function (GatewayAssistantConfiguration $configuration, string $scope, WhatsAppAccountStatus $state, ?array $pending): WhatsAppQrResultDTO {
            $acknowledgedReconnect = $pending !== null && $pending['operation'] === 'reconnect' && ($pending['acknowledged'] ?? false);
            if ($pending !== null && !$acknowledgedReconnect) {
                throw new Failure(Failure::OUTCOME_UNKNOWN);
            }
            if ($state === WhatsAppAccountStatus::Connected) {
                return new WhatsAppQrResultDTO('already_connected', null);
            }
            if ($state === WhatsAppAccountStatus::Provisioning) {
                throw new Failure(GatewayAssistantException::CONFLICT);
            }

            $result = $this->connection->attempt(
                $scope, 'qr', $state, fn () => $this->qr->imageResult($this->client->requestQr($configuration)), $acknowledgedReconnect,
            );
            $this->connection->finishQr($scope, $acknowledgedReconnect);

            return $result;
        });
    }
}
