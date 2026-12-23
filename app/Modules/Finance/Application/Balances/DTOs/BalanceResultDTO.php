<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Balances\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class BalanceResultDTO extends BaseDTO
{
    public function __construct(public string $balance, public string $currency) {}
}
