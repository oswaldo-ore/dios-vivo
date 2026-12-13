<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Modules\Finance\Domain\ValueObjects\MovementAmount;

interface BusinessRepositoryInterface
{
    public function getSingleton(FinancialActor $actor): array;
    /** @return list<string> */
    public function lockActiveBusinessIds(int $limit): array;
    public function changeBalance(string $businessId, string $type, MovementAmount $amount): string;
}
