<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Enums;

enum FinanceOperation
{
    case RegisterIncome;
    case RegisterExpense;
    case RegisterMovements;

}
