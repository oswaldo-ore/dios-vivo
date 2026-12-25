<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\Actions;

use App\Modules\Gateway\Application\WhatsApp\Services\GatewayAssistantContext;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;

final readonly class GetWhatsAppStatusAction
{
    public function __construct(private GatewayAssistantContext $assistant) {}

    public function execute(): WhatsAppAccountStatus
    {
        return $this->assistant->status($this->assistant->selected());
    }
}
