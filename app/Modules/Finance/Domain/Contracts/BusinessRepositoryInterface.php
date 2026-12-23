<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

use Closure;

interface BusinessRepositoryInterface
{
    /** @return array{balance: string, currency: string} */
    public function getFirst(string $userId): array;

    public function lockFirst(): ?string;

    /**
     * @template TResult
     * @param Closure(): TResult $operation
     * @return TResult
     */
    public function run(Closure $operation): mixed;

    /** Reverse a deleted movement using its historical signed ledger effect. */
    public function reverseSaldo(string $businessId, string $type, string $saldo): void;

    /** Apply the exact net effect of a legacy debit/credit batch. */
    public function applyNetBalance(string $businessId, string $net): void;

    /** Apply the exact net to the locked ledger and return its resulting balance. */
    public function applyNetBalanceAndRead(string $businessId, string $net): string;
}
