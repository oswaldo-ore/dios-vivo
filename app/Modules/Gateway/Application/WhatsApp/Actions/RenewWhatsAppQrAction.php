<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;
use App\Modules\Gateway\Application\WhatsApp\Services\RequestWhatsAppQr;

/** @phpstan-import-type QrResult from GatewayAssistantContext */
final readonly class RenewWhatsAppQrAction
{
    public function __construct(private RequestWhatsAppQr $qr) {}

    /** @return QrResult */
    public function execute(): array
    {
        return $this->qr->execute(renew: true);
    }
}
