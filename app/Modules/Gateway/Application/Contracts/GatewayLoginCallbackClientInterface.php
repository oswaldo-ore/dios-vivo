<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Login\DTOs\PendingGatewayLoginDTO;
use App\Modules\Gateway\Application\Login\Enums\GatewayLoginOutcome;

interface GatewayLoginCallbackClientInterface
{
    public function deliver(PendingGatewayLoginDTO $delivery): GatewayLoginOutcome;
}
