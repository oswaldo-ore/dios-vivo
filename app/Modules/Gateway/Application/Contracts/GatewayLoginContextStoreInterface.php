<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginContextDTO;
use App\Modules\Gateway\Application\Login\DTOs\PendingGatewayLoginDTO;

interface GatewayLoginContextStoreInterface
{
    /**
     * Persist the encrypted context for this web session.
     *
     * @return 'stored'|'conflict'|'invalid_binding'|'unavailable'
     */
    public function persist(GatewayLoginContextDTO $context): string;

    public function matchesLocalBinding(GatewayLoginContextDTO $context): bool;

    public function pending(): ?GatewayLoginContextDTO;

    public function pendingDelivery(): ?PendingGatewayLoginDTO;

    public function persistDelivery(PendingGatewayLoginDTO $delivery): bool;

    public function clear(): void;
}
