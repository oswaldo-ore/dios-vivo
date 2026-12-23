<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Login\DTOs\GatewayDelegatedPrincipalDTO;
use App\Modules\Gateway\Application\Login\DTOs\GatewayDelegatedTokenDTO;
use SensitiveParameter;

interface GatewayDelegatedTokenStoreInterface
{
    public function issue(string $user_id, int $expires_at): ?GatewayDelegatedTokenDTO;

    /** Persist the encrypted delivery before committing the PAT insert. */
    public function issueWithPersistedDelivery(string $user_id, int $expires_at, callable $persist): ?GatewayDelegatedTokenDTO;

    public function matches(string $token_id, string $user_id, string $plain_text_token, int $expires_at): bool;

    public function revoke(string $token_id): bool;

    /** Return null for an invalid credential; return a principal with its eligibility otherwise. */
    public function resolveMcpPrincipal(string $token_id, #[SensitiveParameter] string $secret): ?GatewayDelegatedPrincipalDTO;

    public function usesIntegerTokenKeys(): bool;

    /** Classify purpose for ordinary routes, independently of MCP eligibility. */
    public function isDelegatedToken(#[SensitiveParameter] string $bearer): bool;
}
