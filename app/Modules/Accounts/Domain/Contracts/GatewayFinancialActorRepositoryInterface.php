<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Domain\Contracts;

use App\Modules\Accounts\Domain\ValueObjects\GatewayExternalSubject;

interface GatewayFinancialActorRepositoryInterface
{
    public function findEnabledBySubject(GatewayExternalSubject $subject): ?GatewayFinancialActor;
}
