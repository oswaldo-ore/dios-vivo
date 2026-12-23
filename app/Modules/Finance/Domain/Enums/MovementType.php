<?php

declare(strict_types=1);

namespace App\Modules\Finance\Domain\Enums;

enum MovementType: string
{
    case Income = 'ingreso';
    case Expense = 'egreso';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Ingreso',
            self::Expense => 'Egreso',
        };
    }
}
