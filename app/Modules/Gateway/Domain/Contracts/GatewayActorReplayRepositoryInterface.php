<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Domain\Contracts;

interface GatewayActorReplayRepositoryInterface
{
    /** Return false only when this assertion has already been claimed. */
    public function claim(int $integrationId, string $jti, int $expiresAt): bool;
}
