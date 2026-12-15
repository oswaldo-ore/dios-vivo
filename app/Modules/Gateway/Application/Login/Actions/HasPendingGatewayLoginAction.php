<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayLoginContextStoreInterface;

final readonly class HasPendingGatewayLoginAction
{
    public function __construct(private GatewayLoginContextStoreInterface $contexts) {}

    public function execute(): bool
    {
        return $this->contexts->pending() !== null;
    }
}
