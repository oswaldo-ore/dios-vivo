<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\DTOs;

use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Shared\DTOs\BaseDTO;

final readonly class GatewayDelegatedPrincipalDTO extends BaseDTO
{
    public function __construct(
        public GatewayFinancialActor $actor,
        public bool $authorized,
    ) {}
}
