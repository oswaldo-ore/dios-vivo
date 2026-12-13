<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\DTOs;

use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Modules\Finance\Domain\ValueObjects\MovementAmount;
use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class RegisterExpenseDTO extends BaseDTO
{
    public function __construct(
        public FinancialActor $actor,
        #[SensitiveParameter] public string $idempotency_key,
        public string $date,
        public MovementAmount $amount,
        #[SensitiveParameter] public string $description,
        public int $category_id,
    ) {}
}
