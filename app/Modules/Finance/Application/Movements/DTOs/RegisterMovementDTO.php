<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class RegisterMovementDTO extends BaseDTO
{
    public function __construct(
        public string $user_id,
        #[SensitiveParameter] public MovementDTO $movement,
    ) {}
}
