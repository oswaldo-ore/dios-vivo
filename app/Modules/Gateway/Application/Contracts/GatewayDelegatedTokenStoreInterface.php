<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Login\DTOs\GatewayDelegatedTokenDTO;

interface GatewayDelegatedTokenStoreInterface
{
    public function issue(string $user_id, int $expires_at): ?GatewayDelegatedTokenDTO;

    /** Persist the encrypted delivery before committing the PAT insert. */
    public function issueWithPersistedDelivery(string $user_id, int $expires_at, callable $persist): ?GatewayDelegatedTokenDTO;

    public function matches(string $token_id, string $user_id, string $plain_text_token, int $expires_at): bool;

    public function revoke(string $token_id): bool;
}
