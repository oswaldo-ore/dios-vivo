<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use Closure;

interface GatewayLifecycleLock
{
    /**
     * @template T
     * @param Closure(): T $work
     * @return T
     */
    public function synchronized(Closure $work): mixed;

    /**
     * Read the durable record inside the synchronized callback.
     *
     * @param string $scope SHA-256 account scope (lowercase hex)
     * @return array{generation: int, operation: 'disconnect'|'reconnect'}|null
     */
    public function pending(string $scope): ?array;

    /**
     * Commit the record before issuing the POST, inside the synchronized callback.
     *
     * @param 'disconnect'|'reconnect' $operation
     */
    public function markPending(string $scope, int $generation, string $operation): void;

    /** Clear a definitively rejected attempt inside the synchronized callback. */
    public function clearPending(string $scope): void;
}
