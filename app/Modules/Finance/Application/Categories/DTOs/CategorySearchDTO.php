<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Categories\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class CategorySearchDTO extends BaseDTO
{
    /** @param array{include_disabled?: bool|null} $filters */
    public function __construct(
        public string $user_id,
        public array $filters = [],
    ) {}

    public static function withoutValidation(array $data): static
    {
        return parent::withoutValidation([
            'user_id' => $data['user_id'],
            'filters' => array_intersect_key($data, ['include_disabled' => true]),
        ]);
    }

    public static function rules(): array
    {
        return [
            'user_id' => ['present', 'string'],
            'include_disabled' => ['sometimes', 'required', 'boolean:strict'],
        ];
    }

    public static function messages(): array
    {
        return ['include_disabled.boolean' => 'Include disabled must be a boolean.'];
    }
}
