<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Balances\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class GetBalanceDTO extends BaseDTO
{
    public function __construct(public string $user_id) {}
}
