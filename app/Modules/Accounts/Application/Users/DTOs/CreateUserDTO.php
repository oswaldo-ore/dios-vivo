<?php

declare(strict_types=1);

namespace App\Modules\Accounts\Application\Users\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class CreateUserDTO extends BaseDTO
{
    public function __construct(
        public string $ci,
        public string $name,
        public string $last_name,
        public string $complement,
        public string $email,
        #[SensitiveParameter] public string $password,
        public int $rol_id,
        public ?string $telephone = null,
    ) {}

    public static function messages(): array
    {
        return [];
    }

    public static function rules(): array
    {
        return [
            'ci' => 'required|numeric|unique:users,ci',
            'name' => 'required',
            'last_name' => 'required',
            'complement' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|max:20',
            'rol_id' => 'required|integer|exists:rols,id,deleted_at,NULL',
            'telephone' => 'nullable|string',
        ];
    }
}
