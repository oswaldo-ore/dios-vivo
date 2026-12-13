<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Balances\Actions;

use App\Modules\Finance\Application\Balances\DTOs\GetBalanceDTO;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;

final readonly class GetBalanceAction
{
    public function __construct(private BusinessRepositoryInterface $balances) {}

    /** @return array{balance: string, currency: string} */
    public function execute(GetBalanceDTO $dto): array
    {
        return $this->balances->getSingleton($dto->actor);
    }
}
