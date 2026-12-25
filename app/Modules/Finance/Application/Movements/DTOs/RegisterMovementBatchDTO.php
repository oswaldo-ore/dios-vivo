<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class RegisterMovementBatchDTO extends BaseDTO
{
    /** @param list<MovementDTO> $movements */
    public function __construct(
        public string $user_id,
        #[SensitiveParameter] public array $movements,
        #[SensitiveParameter] public ?string $idempotency_key = null,
    ) {}

    public static function rules(): array
    {
        return [
            'user_id' => ['bail', 'required', 'string', 'regex:/\A[1-9][0-9]{0,19}\z/', 'numeric', 'max:18446744073709551615'],
            'idempotency_key' => ['bail', 'sometimes', 'required', 'string', 'regex:/\A[A-Za-z0-9._:-]{1,128}\z/'],
            'movements' => ['bail', 'required', 'array', 'list'],
            'movements.*' => ['required', 'array:type,date,category_id,amount,description,more_description'],
            ...MovementDTO::nestedRules('movements.*'),
        ];
    }

    public static function messages(): array
    {
        return [
            'idempotency_key.regex' => 'The idempotency key must be 1 to 128 permitted ASCII characters.',
            ...MovementDTO::nestedMessages('movements.*'),
        ];
    }

    public static function withoutValidation(#[SensitiveParameter] array $data): static
    {
        $data['movements'] = array_map(MovementDTO::withoutValidation(...), $data['movements']);

        return parent::withoutValidation($data);
    }
}
