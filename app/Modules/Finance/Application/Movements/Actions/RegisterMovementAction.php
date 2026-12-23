<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\Actions;

use App\Modules\Finance\Application\Movements\DTOs\MovementDetailDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementDTO;
use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Domain\Enums\MovementType;
use SensitiveParameter;

final readonly class RegisterMovementAction
{
    public function __construct(private BookRepositoryInterface $movements) {}

    /** Insert a movement and its details in the caller's open ledger transaction. */
    public function execute(#[SensitiveParameter] RegisterMovementDTO $dto): string
    {
        $this->movements->assertMovementTransaction();
        $movement = $dto->movement;
        $income = $movement->type === MovementType::Income;
        $id = $this->movements->insertBatchMovement(
            $dto->user_id,
            $movement->type->value,
            $movement->date,
            $movement->category_id,
            $income ? '0' : $movement->amount,
            $income ? $movement->amount : '0',
            $movement->amount,
            $movement->description,
        );
        $this->movements->insertMovementDetails($id, array_map(
            static fn (MovementDetailDTO $detail): array => ['nombre' => $detail->name, 'precio' => $detail->price],
            $movement->details,
        ));

        return $id;
    }
}
