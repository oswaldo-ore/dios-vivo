<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Domain\Contracts;

interface GatewayFinancialActor
{
    public function gatewayActorId(): string;
}
