<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayLoginContextStoreInterface;

final readonly class ExpireGatewayLoginAction
{
    public function __construct(
        private GatewayLoginContextStoreInterface $contexts,
        private CancelGatewayLoginAction $cancel,
    ) {}

    public function execute(): void
    {
        $context = $this->contexts->pending();
        if ($context !== null && $context->expires_at <= time()) {
            $this->cancel->execute();
        }
    }
}
