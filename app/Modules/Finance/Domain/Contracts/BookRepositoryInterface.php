<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

use App\Modules\Finance\Domain\ValueObjects\MovementAmount;

/**
 * All operations are performed inside the shared ledger transaction after locking its business.
 *
 */
interface BookRepositoryInterface
{
    public function insertMovement(
        string $userId,
        string $type,
        string $date,
        int $categoryId,
        MovementAmount $amount,
        string $description,
    ): string;

}
