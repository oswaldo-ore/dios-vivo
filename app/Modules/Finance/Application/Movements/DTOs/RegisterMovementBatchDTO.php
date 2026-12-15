<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class RegisterMovementBatchDTO extends BaseDTO
{
    public function __construct(public string $books) {}

    public static function rules(): array
    {
        return ['books' => ['required', 'string']];
    }
}
