<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\WhatsApp\DTOs\GatewayAssistantConfiguration;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppStatusResultDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\ChangeWhatsAppConnection;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;

final readonly class GetWhatsAppStatusAction
{
    public function __construct(private ChangeWhatsAppConnection $connection) {}

    public function execute(): WhatsAppStatusResultDTO
    {
        return $this->connection->withStatus(
            static fn (GatewayAssistantConfiguration $configuration, string $scope, WhatsAppAccountStatus $state, ?array $pending): WhatsAppStatusResultDTO
                => new WhatsAppStatusResultDTO($state, $pending['operation'] ?? null),
            readOnly: true,
        );
    }
}
