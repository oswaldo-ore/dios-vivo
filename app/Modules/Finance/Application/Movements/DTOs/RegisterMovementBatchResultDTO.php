<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class RegisterMovementBatchResultDTO extends BaseDTO
{
    /** @param list<string> $movement_ids */
    public function __construct(
        public array $movement_ids,
        public string $net,
        public ?string $balance,
    ) {}
}
