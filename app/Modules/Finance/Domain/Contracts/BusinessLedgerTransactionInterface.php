<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

use Closure;

interface BusinessLedgerTransactionInterface
{
    /**
     * Run work after locking the first active business. New writers require a
     * singleton; legacy writers may retain their first-row and empty behavior.
     *
     * @template TResult
     * @param Closure(?string): TResult $operation
     * @return TResult
     */
    public function run(Closure $operation, bool $requireSingleton = false): mixed;
}
