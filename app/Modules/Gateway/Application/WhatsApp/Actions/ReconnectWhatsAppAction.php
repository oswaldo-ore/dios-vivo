<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\WhatsApp\DTOs\ReconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\ChangeWhatsAppConnection;
use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;

/** @phpstan-import-type Connection from GatewayAssistantContext */
final readonly class ReconnectWhatsAppAction
{
    public function __construct(private ChangeWhatsAppConnection $connection) {}

    /** @return Connection */
    public function execute(ReconnectWhatsAppDTO $dto): array
    {
        return $this->connection->execute('reconnect', $dto->expected_generation);
    }
}
