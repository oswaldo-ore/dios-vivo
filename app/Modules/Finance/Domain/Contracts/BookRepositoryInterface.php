<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

/**
 * All operations are performed inside the shared ledger transaction after locking its business.
 *
 */
interface BookRepositoryInterface
{
    /** Require an open transaction on the movement persistence connection. */
    public function assertMovementTransaction(): void;

    /**
     * Lock, soft-delete and return the movement's reversal data.
     *
     * @return array{type: string, saldo: string}|null
     */
    public function lockAndDelete(string $id): ?array;

    /**
     * Persist one line of a debit/credit batch and return its ID.
     */
    public function insertBatchMovement(
        string $userId,
        string $type,
        string $date,
        int $categoryId,
        string $debe,
        string $haber,
        string $saldo,
        string $description,
    ): string;

    /**
     * @param list<array{nombre: string, precio: string}> $details
     */
    public function insertMovementDetails(string $movementId, array $details): void;

}
