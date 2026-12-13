<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Contracts;

use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Modules\Finance\Domain\ValueObjects\MovementAmount;

interface BusinessRepositoryInterface
{
    /** @return array{balance: string, currency: string} */
    public function getFirst(FinancialActor $actor): array;

    public function lockFirst(): ?string;

    public function changeBalance(string $businessId, string $type, MovementAmount $amount): string;
}
