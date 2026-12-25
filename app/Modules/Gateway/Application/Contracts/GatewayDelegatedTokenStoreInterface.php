<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Mcp\DTOs\GatewayDelegatedPrincipalDTO;
use SensitiveParameter;

interface GatewayDelegatedTokenStoreInterface
{
    /** Return null for an invalid credential; return a principal with its eligibility otherwise. */
    public function resolveMcpPrincipal(string $token_id, #[SensitiveParameter] string $secret): ?GatewayDelegatedPrincipalDTO;

    public function usesIntegerTokenKeys(): bool;

    /** Classify purpose for ordinary routes, independently of MCP eligibility. */
    public function isDelegatedToken(#[SensitiveParameter] string $bearer): bool;
}
