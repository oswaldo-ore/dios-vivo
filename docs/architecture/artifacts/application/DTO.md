# DTO

## Quick Contract

- **Layer / location:** Application / `app/Modules/{Module}/Application/{Context}/DTOs/`.
- **Purpose:** Carry typed, transport-independent data into or out of a use case.
- **Input / output:** Explicitly validated and normalized values / immutable typed data.
- **Dependencies:** Domain/Application values and the shared [BaseDTO](../shared/BASE_DTO.md) validation contract. Concrete input DTOs may declare Laravel validation rules.
- **Required shape:** One DTO per feature/use case; readonly typed fields; snake_case properties and simple constructors.
- **Allowed:** Explicit mapping and narrowly defined data normalization.
- **Forbidden:** Request, Model, Eloquent, transport dependencies, business authorization, raw-request mass assignment or implicit coercion.
- **Special:** Trusted Finance actor and search DTO rules are defined in the full specification; do not accept caller-controlled actor identity.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
application. `app/Modules/{Module}/Application/{Context}/DTOs/`

## Naming Convention

- **File / class:** `{Feature}DTO.php` / `{Feature}DTO`; search DTOs use `{Resource}SearchDTO`.
- **Namespace:** `App\Modules\{Module}\Application\{Context}\DTOs`.
- **Properties and matching constructor parameters:** snake_case exactly; public promoted typed properties. Use the [BaseDTO](../shared/BASE_DTO.md) construction API.
- **Search pairing:** `{Resource}SearchDTO` pairs with `{Resource}SearchRequest`; search actions use `Search{PluralResource}Action`.

## Rules
- One DTO per feature/use case; share only identical semantic contracts.
- Use readonly typed fields; inheritance only for genuine substitutable shared contracts (base cannot be final). Prefer composition.
- No Request, Model or transport dependency.
- For Finance writes, pass `user_id` as a string derived only from trusted adapter context. Do not expose `user_id` as a settable input field. Use neutral `FinanceOperation` values in application idempotency contracts, never a transport-specific persistence-column name.
- Input DTOs own `rules()` and `messages()` for their input contract. Prefer native rules, enums and Value Objects. For construction and nested rules use [BaseDTO](../shared/BASE_DTO.md). Keep business policy out of DTOs. Output and trusted internal DTOs need no input rules. Use a result DTO only where the [Action return contract](ACTION.md#return-contract) calls for a named structure.
- Keep rules and messages declarative. Prefer Laravel's native rules, then reuse an existing [Rule](../presentation/VALIDATION_RULE.md). Use `Rule::enum()` for enum input. Introduce a custom Rule only if Laravel cannot express the same contract clearly and exactly. Do not define anonymous validation classes, complex validation closures, or reusable validation/normalization helpers inside a DTO.
- Define required fields, types, formats, numeric ranges and nested structure in the owning input DTO. Validate any authenticated identifier that enters that DTO against the same input contract, but supply it only from trusted context. Do not introduce a DTO solely to validate an identifier.
- Use `from()` for input that still requires validation. Use `withoutValidation()` only for validator output or trusted internal values that already satisfy the target contract. Do not send raw external values to a constructor or to unchecked hydration.
- Map between DTOs only when they express different contracts, such as distinct validation policies or a wire input and a normalized use-case input. Reuse one DTO when the fields, invariants and ownership are equivalent. Pass typed values across a necessary mapping; do not serialize a DTO to an array just to reconstruct an equivalent DTO.
- For the same financial use case, apply one business input contract across channels. Differences in protocol, actor discovery, or required idempotency metadata do not justify separate financial rules. Verify real dependencies before narrowing an existing monetary contract.
- Represent exact money as decimal strings at input and output boundaries. Distinguish movement amounts from detail prices when they have different business precision; use the same rules for each across channels.
- Use a [Value Object](../domain/VALUE_OBJECT.md) for a domain value with its own invariants. Introduce a nested DTO only for an independent typed data contract. Verify omitted fields, explicit null, empty collections and malformed members against the actual Laravel rules before adding custom code.
- `{Resource}SearchDTO` defines static `rules()` and `messages()`. Presentation validates before construction. Map only supplied filter keys, retaining explicit null and empty values. For searches that expose ordering and pagination, carry the ordered field-to-direction map, `paginate`, `page` and `per_page` as validated, normalized data.

## Example
`CreateExpenseDTO.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Expenses\DTOs;


use App\Shared\DTOs\BaseDTO;

final readonly class CreateExpenseDTO extends BaseDTO {
    public function __construct(
        public string $user_id,
        public string $account_id,
        public int $amount,
        public string $currency,
    ) {}

    public static function rules(): array {
        return [
            'user_id' => ['required', 'string'],
            'account_id' => ['required', 'string'],
            'amount' => ['required', 'integer:strict', 'min:1'],
            'currency' => ['required', 'string', 'size:3'],
        ];
    }
}
```

Supply `user_id` from trusted context. Use [BaseDTO](../shared/BASE_DTO.md) to choose the appropriate construction method.

## Search DTO example

`IncomeSearchDTO.php` pairs with the illustrative `IncomeSearchRequest`. Its `withoutValidation()` maps validated filter fields to the typed DTO.

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Incomes\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class IncomeSearchDTO extends BaseDTO
{
    public function __construct(
        public array $filters,
        public array $sort,
        public bool $paginate,
        public int $page,
        public int $per_page,
    ) {}

    public static function withoutValidation(array $data): static
    {
        $filters = array_intersect_key($data, ['amount' => true]);
        if (isset($filters['amount'])) {
            $filters['amount'] = (int) $filters['amount'];
        }

        return new self(
            filters: $filters,
            sort: $data['sort'] ?? [],
            paginate: (bool) ($data['paginate'] ?? true),
            page: (int) ($data['page'] ?? 1),
            per_page: (int) ($data['per_page'] ?? 20),
        );
    }

    public static function rules(): array
    {
        return [
            'amount' => ['nullable', 'integer'],
            'sort' => ['sometimes', 'array'],
            'sort.*' => ['required', 'in:asc,desc'],
            'paginate' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }

    public static function messages(): array
    {
        return ['sort.*.in' => 'Use asc or desc.'];
    }
}
```

## Testing
Test mapping and nontrivial normalization.
