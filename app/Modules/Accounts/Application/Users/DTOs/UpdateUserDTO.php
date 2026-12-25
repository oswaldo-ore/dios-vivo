<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Application\Users\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class UpdateUserDTO extends BaseDTO
{
    public function __construct(
        public string $name,
        public string $last_name,
        public string $email,
        public int $rol_id,
        public ?string $telephone = null,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => 'required|string',
            'last_name' => 'required|string',
            'email' => 'required|email',
            'telephone' => 'nullable|string',
            'rol_id' => 'required|integer|exists:rols,id,deleted_at,NULL',
        ];
    }

    public static function withoutValidation(#[SensitiveParameter] array $data): static
    {
        $data['rol_id'] = (int) $data['rol_id'];

        return parent::withoutValidation($data);
    }
}
