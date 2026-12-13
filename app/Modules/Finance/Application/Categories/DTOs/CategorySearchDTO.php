<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Categories\DTOs;

use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Shared\DTOs\BaseDTO;

final readonly class CategorySearchDTO extends BaseDTO
{
    /** @param array{include_disabled?: bool|null} $filters */
    public function __construct(
        public FinancialActor $actor,
        public array $filters = [],
    ) {}

    public static function fromValidated(FinancialActor $actor, array $data): self
    {
        return new self($actor, array_intersect_key($data, self::rules()));
    }

    public static function rules(): array
    {
        return ['include_disabled' => ['sometimes', 'required', 'boolean:strict']];
    }

    public static function messages(): array
    {
        return ['include_disabled.boolean' => 'Include disabled must be a boolean.'];
    }
}
