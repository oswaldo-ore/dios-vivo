<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Application\Users\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class UpdateUserDTO extends BaseDTO
{
    public static function rules(): array
    {
        return ['rol_id' => 'required|integer|exists:rols,id,deleted_at,NULL'];
    }

    public static function messages(): array
    {
        return [];
    }
}
