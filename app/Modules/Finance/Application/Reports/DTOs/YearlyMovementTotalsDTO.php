<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Reports\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class YearlyMovementTotalsDTO extends BaseDTO
{
    public function __construct(
        public int|float|string $total_ingreso,
        public int|float|string $total_egreso,
        public int|float|string $saldo_anual,
    ) {}
}
