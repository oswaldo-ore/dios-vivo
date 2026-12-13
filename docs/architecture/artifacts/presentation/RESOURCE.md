# RESOURCE

## Quick Contract

- **Layer / location:** Presentation / `app/Modules/{Module}/Presentation/Http/Resources/`.
- **Purpose:** Transform an application/domain result into the public HTTP response shape.
- **Input / output:** Result object / serialized response with snake_case keys.
- **Allowed:** Output mapping and safe representation of already-loaded data.
- **Forbidden:** Database queries, business rules, sensitive-field exposure or lazy-loading triggers.
- **Special:** Reuse only identical output contracts; preserve legacy public contracts unless migration is approved.

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Resources/`

## Rules
- Output keys use snake_case; preserve legacy public contracts unless migration is approved.
- Reuse only identical output contracts; no queries or business rules.
- Do not expose sensitive fields or trigger lazy loading.

## Example
`ExpenseResource.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;

final class ExpenseResource extends JsonResource {
    public function toArray(Request $request): array {
        return ['id' => $this->resource->id,
            'account_id' => $this->resource->accountId,
            'amount' => $this->resource->amount->minorUnits,
            'currency' => $this->resource->amount->currency];
    }
}
```

## Testing
Test output shape.
