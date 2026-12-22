<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\TechnicalTokens\DTOs\GatewayTechnicalPrincipalDTO;
use SensitiveParameter;

interface GatewayTechnicalPrincipalResolverInterface
{
    /** A null result means invalid credentials; a null project in the result means an unbound principal. */
    public function resolve(#[SensitiveParameter] string $credential): ?GatewayTechnicalPrincipalDTO;
}
