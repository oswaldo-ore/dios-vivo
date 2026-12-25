<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;

final readonly class DisconnectWhatsAppAction
{
    public function __construct(
        private GatewayAssistantContext $assistant,
        private GatewayAssistantClient $client,
    ) {}

    /** @return 'disconnecting'|'already_disconnected' */
    public function execute(DisconnectWhatsAppDTO $dto): string
    {
        $configuration = $this->assistant->selectedForChange();
        $state = $this->assistant->status($configuration);
        if ($state === WhatsAppAccountStatus::Disconnected) {
            return 'already_disconnected';
        }
        if ($state === WhatsAppAccountStatus::Provisioning) {
            throw new Failure(GatewayAssistantException::CONFLICT);
        }

        $response = $this->assistant->sendChange(fn () => $this->client->disconnect($configuration));

        return $response['status'];
    }
}
