<?php

declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Repositories;

use App\Modules\Finance\Domain\Contracts\BusinessLedgerTransactionInterface;
use App\Modules\Finance\Domain\Exceptions\BusinessBalanceUnavailable;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use Closure;
use Illuminate\Database\ConnectionInterface;

final readonly class MySqlBusinessLedgerTransaction implements BusinessLedgerTransactionInterface
{
    public function __construct(private ConnectionInterface $database, private BusinessRepositoryInterface $businesses) {}

    public function run(Closure $operation, bool $requireSingleton = false): mixed
    {
        return $this->database->transaction(function () use ($operation, $requireSingleton): mixed {
            $businesses = $this->businesses->lockActiveBusinessIds($requireSingleton ? 2 : 1);

            if ($requireSingleton && $businesses === []) {
                throw BusinessBalanceUnavailable::uninitialized();
            }
            if ($requireSingleton && count($businesses) > 1) {
                throw BusinessBalanceUnavailable::ambiguous();
            }

            $business = $businesses[0] ?? null;

            return $operation($business);
        });
    }
}
