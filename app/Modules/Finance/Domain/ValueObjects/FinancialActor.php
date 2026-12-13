<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\ValueObjects;

final readonly class FinancialActor
{
    public function __construct(public string $userId) {}
}
