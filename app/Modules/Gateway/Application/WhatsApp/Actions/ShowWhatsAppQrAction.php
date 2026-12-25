<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppQrResultDTO;
use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;
use App\Modules\Gateway\Application\WhatsApp\Services\RequestWhatsAppQr;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;

final readonly class ShowWhatsAppQrAction
{
    public function __construct(
        private GatewayAssistantContext $assistant,
        private GatewayAssistantClient $client,
        private RequestWhatsAppQr $qr,
    ) {}

    public function execute(): WhatsAppQrResultDTO
    {
        $configuration = $this->assistant->selectedForChange();
        $state = $this->assistant->status($configuration);
        if ($state === WhatsAppAccountStatus::Connected) {
            return new WhatsAppQrResultDTO('already_connected', null);
        }
        if ($state === WhatsAppAccountStatus::Provisioning) {
            throw new Failure(GatewayAssistantException::CONFLICT);
        }

        return $this->assistant->sendChange(fn () => $this->qr->imageResult($this->client->requestQr($configuration)));
    }
}
