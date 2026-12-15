<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayDelegatedTokenStoreInterface;
use App\Modules\Gateway\Application\Contracts\GatewayLoginContextStoreInterface;

final readonly class CancelGatewayLoginAction
{
    public function __construct(
        private GatewayLoginContextStoreInterface $contexts,
        private GatewayDelegatedTokenStoreInterface $tokens,
    ) {}

    public function execute(): bool
    {
        $delivery = $this->contexts->pendingDelivery();
        if ($delivery !== null && ! $this->tokens->revoke($delivery->token_id)) {
            return false;
        }
        $this->contexts->clear();

        return true;
    }
}
