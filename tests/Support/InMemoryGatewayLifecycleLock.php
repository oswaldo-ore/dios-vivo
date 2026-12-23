<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Gateway\Application\Contracts\GatewayLifecycleLock;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use Closure;

/** Test double for lifecycle behavior, not filesystem durability. */
final class InMemoryGatewayLifecycleLock implements GatewayLifecycleLock
{
    private bool $locked = false;

    /** @var array<string, array{operation: string, before: string, acknowledged: bool}> */
    private array $records = [];

    public function synchronized(Closure $work): mixed
    {
        if ($this->locked) {
            throw new Failure(Failure::BUSY);
        }

        $this->locked = true;
        try {
            return $work();
        } finally {
            $this->locked = false;
        }
    }

    public function pending(string $scope): ?array
    {
        $this->requireLock();

        return $this->records[$scope] ?? null;
    }

    public function markPending(string $scope, string $operation, string $before, bool $acknowledged = false): void
    {
        $this->requireLock();
        $this->records[$scope] = compact('operation', 'before', 'acknowledged');
    }

    public function clearPending(string $scope): void
    {
        $this->requireLock();
        unset($this->records[$scope]);
    }

    private function requireLock(): void
    {
        if (! $this->locked) {
            throw new Failure(Failure::COORDINATION_UNAVAILABLE);
        }
    }
}
