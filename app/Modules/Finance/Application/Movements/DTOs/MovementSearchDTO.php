<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\DTOs;

use App\Modules\Finance\Domain\Enums\MovementType;
use App\Shared\DTOs\BaseDTO;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final readonly class MovementSearchDTO extends BaseDTO
{
    /** @param array{date_start?: string|null, date_end?: string|null, category_id?: int|null, type?: string|null} $filters */
    public function __construct(
        public string $user_id,
        public array $filters = [],
        public int $page = 1,
        public int $per_page = 25,
    ) {}

    public static function withoutValidation(array $data): static
    {
        return parent::withoutValidation([
            'user_id' => $data['user_id'],
            'filters' => array_intersect_key($data, array_flip(['date_start', 'date_end', 'category_id', 'type'])),
            'page' => $data['page'] ?? 1,
            'per_page' => $data['per_page'] ?? 25,
        ]);
    }

    /** @return array{category_id?: int|null, type?: string|null} */
    public function movementFilters(): array
    {
        return array_intersect_key($this->filters, ['category_id' => true, 'type' => true]);
    }

    public static function rules(): array
    {
        return [
            'user_id' => ['present', 'string'],
            'date_start' => ['bail', 'sometimes', 'required', 'string', 'regex:/\A(?!0000-)[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', 'date_format:Y-m-d'],
            'date_end' => ['bail', 'sometimes', 'required', 'string', 'regex:/\A(?!0000-)[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', 'date_format:Y-m-d'],
            'category_id' => ['sometimes', 'required', 'integer:strict', 'min:0'],
            'type' => ['bail', 'sometimes', 'required', 'string', Rule::enum(MovementType::class)],
            'page' => ['sometimes', 'required', 'integer:strict', 'between:1,1000'],
            'per_page' => ['sometimes', 'required', 'integer:strict', 'between:1,100'],
        ];
    }

    public static function messages(): array
    {
        return [
            'per_page.between' => 'Per page must be between 1 and 100.',
            'type.'.Enum::class => 'Type must be ingreso or egreso.',
        ];
    }
}
