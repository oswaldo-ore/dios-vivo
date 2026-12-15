<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\Actions;

use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;

final readonly class DeleteMovementAction
{
    public function __construct(
        private BookRepositoryInterface $movements,
        private BusinessRepositoryInterface $businesses,
    ) {}

    public function execute(string $movement_id): bool
    {
        return $this->businesses->run(function () use ($movement_id): bool {
            $businessId = $this->businesses->lockFirst();
            $movement = $this->movements->lockAndDelete($movement_id);
            if ($movement === null) {
                return false;
            }

            if ($businessId !== null) {
                $this->businesses->reverseSaldo($businessId, $movement['type'], $movement['saldo']);
            }

            return true;
        });
    }
}
