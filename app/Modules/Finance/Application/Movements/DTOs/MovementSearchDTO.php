<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\DTOs;

use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Shared\DTOs\BaseDTO;

final readonly class MovementSearchDTO extends BaseDTO
{
    /** @param array{date_start?: string|null, date_end?: string|null, category_id?: int|null, type?: string|null} $filters */
    public function __construct(
        public FinancialActor $actor,
        public array $filters = [],
        public int $page = 1,
        public int $per_page = 25,
    ) {}

    public static function fromValidated(FinancialActor $actor, array $data): self
    {
        return new self(
            actor: $actor,
            filters: array_intersect_key($data, array_flip(['date_start', 'date_end', 'category_id', 'type'])),
            page: $data['page'] ?? 1,
            per_page: $data['per_page'] ?? 25,
        );
    }

    /** @return array{category_id?: int|null, type?: string|null} */
    public function movementFilters(): array
    {
        return array_intersect_key($this->filters, ['category_id' => true, 'type' => true]);
    }

    public static function rules(): array
    {
        return [
            'date_start' => ['sometimes', 'required', 'string'],
            'date_end' => ['sometimes', 'required', 'string'],
            'category_id' => ['sometimes', 'required', 'integer:strict', 'min:0'],
            'type' => ['sometimes', 'required', 'string', 'in:ingreso,egreso'],
            'page' => ['sometimes', 'required', 'integer:strict', 'between:1,1000'],
            'per_page' => ['sometimes', 'required', 'integer:strict', 'between:1,100'],
        ];
    }

    public static function messages(): array
    {
        return [
            'per_page.between' => 'Per page must be between 1 and 100.',
            'type.in' => 'Type must be ingreso or egreso.',
        ];
    }
}
