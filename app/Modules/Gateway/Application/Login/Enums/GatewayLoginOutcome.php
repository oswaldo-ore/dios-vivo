<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\Enums;

enum GatewayLoginOutcome: string
{
    case Delivered = 'delivered';
    case Transient = 'transient';
    case Rejected = 'rejected';
    case Pending = 'pending';
    case Expired = 'expired';
    case Unavailable = 'unavailable';
    case Skipped = 'skipped';
}
