<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;

/** @phpstan-import-type AccountConnection from GatewayAssistantContext */
final readonly class GetWhatsAppStatusAction
{
    public function __construct(private GatewayAssistantContext $assistant) {}

    /** @return AccountConnection */
    public function execute(): array
    {
        return $this->assistant->accountStatus($this->assistant->selected());
    }
}
