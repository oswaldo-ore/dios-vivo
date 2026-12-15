<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Categories\DTOs;

use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use SensitiveParameter;

final readonly class CreateCategoryDTO
{
    public function __construct(
        public FinancialActor $actor,
        public string $name,
        public string $type,
        #[SensitiveParameter] public string $idempotency_key,
    ) {}
}
