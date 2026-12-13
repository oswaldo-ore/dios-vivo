<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\ChangeWhatsAppConnection;
use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;

/** @phpstan-import-type Connection from GatewayAssistantContext */
final readonly class DisconnectWhatsAppAction
{
    public function __construct(private ChangeWhatsAppConnection $connection) {}

    /** @return Connection */
    public function execute(DisconnectWhatsAppDTO $dto): array
    {
        return $this->connection->execute('disconnect', $dto->expected_generation);
    }
}
