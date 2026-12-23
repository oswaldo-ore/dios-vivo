<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Domain\Enums;

enum WhatsAppAccountStatus: string
{
    case Provisioning = 'PROVISIONING';
    case Connecting = 'CONNECTING';
    case Connected = 'CONNECTED';
    case Disconnected = 'DISCONNECTED';
}
