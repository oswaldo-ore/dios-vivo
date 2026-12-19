# DTO

## Quick Contract

- **Layer / location:** Application / `app/Modules/{Module}/Application/{Context}/DTOs/`.
- **Purpose:** Carry typed, transport-independent data into or out of a use case.
- **Input / output:** Explicitly validated and normalized values / immutable typed data.
- **Dependencies:** Framework-free Domain/Application values and `Shared/DTOs/BaseDTO.php`.
- **Required shape:** One DTO per feature/use case; readonly typed fields; snake_case properties.
- **Allowed:** Explicit mapping and narrowly defined data normalization.
- **Forbidden:** Request, Model, Eloquent, transport dependencies, business authorization, raw-request mass assignment or implicit coercion.
- **Special:** Trusted Finance actor and search DTO rules are defined in the full specification; do not accept caller-controlled actor identity.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
application. `app/Modules/{Module}/Application/{Context}/DTOs/`

## Naming Convention

- **File / class:** `{Feature}DTO.php` / `{Feature}DTO`; search DTOs use `{Resource}SearchDTO`.
- **Namespace:** `App\Modules\{Module}\Application\{Context}\DTOs`.
- **Properties and matching constructor parameters:** snake_case exactly; public promoted typed properties. DTO conversion methods use the established `from()`, `fromValidated()`, `rules()` and `messages()` names where applicable.
- **Search pairing:** `{Resource}SearchDTO` pairs with `{Resource}SearchRequest`; search actions use `Search{PluralResource}Action`.

## Rules
- One DTO per feature/use case; share only identical semantic contracts.
- Use readonly typed fields; inheritance only for genuine substitutable shared contracts (base cannot be final). Prefer composition.
- No Request, Model or transport dependency.
- For Finance writes, use a neutral `FinancialActor` value built only from trusted adapter context. Its ID identifies the actor but confers no authorization. Do not expose an actor-ID input field that callers can set arbitrarily. Use neutral `FinanceOperation` values (`RegisterIncome`, `RegisterExpense`) in application idempotency contracts, never a transport-specific persistence-column name.
- Data-bearing HTTP FormRequests delegate `rules()` and `messages()` to an application DTO that owns the input contract. The DTO remains framework-independent; use neutral rule strings/arrays (including enum values) and keep transport-specific response behavior in the Request. Empty-input endpoints do not require synthetic input DTOs.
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
        public string $actor_id,
        public string $account_id,
        public int $amount,
        public string $currency,
    ) {}
}
```

Use `CreateExpenseDTO::from($validatedData)` with trusted actor fields and explicitly normalized types. DTO properties are snake_case. See [BaseDTO](../shared/BASE_DTO.md) and [Search Request](../presentation/REQUEST.md).

## Search DTO example

`IncomeSearchDTO.php` pairs with the illustrative `IncomeSearchRequest`. Only validated input reaches `fromValidated()`.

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

    public static function fromValidated(array $data): self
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

## Persistence and data naming clarification
Use snake_case for plural table names, columns, persisted Eloquent attributes, DTO fields, validated request fields and owned API resource keys. Use camelCase for methods and local variables; preserve external contracts and map explicitly. Use Eloquent ORM and Laravel Schema Builder for models, relationships, queries, transactions and migrations. Repositories own persistence; Actions and Controllers must not query models directly. Prefer Eloquent/query builder; raw SQL requires a documented technical reason and parameter binding. Never concatenate untrusted input into SQL.

```php
public readonly string $project_id;
```
Illustrative naming example, not authorization to add a table or feature.
