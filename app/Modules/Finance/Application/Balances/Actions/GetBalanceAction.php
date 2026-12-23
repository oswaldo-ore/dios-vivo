<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Balances\Actions;

use App\Modules\Finance\Application\Balances\DTOs\BalanceResultDTO;
use App\Modules\Finance\Application\Balances\DTOs\GetBalanceDTO;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;

final readonly class GetBalanceAction
{
    public function __construct(private BusinessRepositoryInterface $balances) {}

    public function execute(GetBalanceDTO $dto): BalanceResultDTO
    {
        $balance = $this->balances->getFirst($dto->user_id);

        return new BalanceResultDTO($balance['balance'], $balance['currency']);
    }
}
