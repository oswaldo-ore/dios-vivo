<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

interface GatewayLoginCompletionClaimInterface
{
    /** @return array{status: 'acquired'|'completed'|'busy'|'unavailable', owner?: string} */
    public function acquire(string $project_id, string $integration_id, string $challenge_id, string $user_id, int $ttl, bool $has_delivery): array;

    public function reserveIssuance(string $project_id, string $integration_id, string $challenge_id, string $user_id, string $owner, int $ttl): bool;

    public function complete(string $project_id, string $integration_id, string $challenge_id, string $user_id, string $owner, int $ttl, bool $delivered): bool;

    public function release(string $project_id, string $integration_id, string $challenge_id, string $owner): void;
}
