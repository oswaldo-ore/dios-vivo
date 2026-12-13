# MODEL

## Quick Contract

- **Layer / location:** Infrastructure / `app/Modules/{Module}/Infrastructure/Models/`.
- **Purpose:** Map the audited persistence schema through Eloquent.
- **Responsibilities:** Table, attributes, casts, relationships and reusable persistence scopes.
- **Dependencies:** Laravel/Eloquent and persistence schema.
- **Consumers:** Infrastructure Repositories query Models.
- **Forbidden:** Controller/Action direct access, complex business workflows or Application orchestration.
- **Special:** Reuse existing models/scopes; historical column names remain infrastructure details.

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Models/`

## Rules
- Define the persistence table, attributes, casts, relationships and reusable scopes against the audited schema. Reuse existing models and preserve their scopes.
- Repositories query models. Controllers and Actions do not use them directly. Keep complex business workflows and application orchestration out of models.
- Persistence models and historical column names are infrastructure details. In particular, the legacy `mcp_idempotency_records.tool` mapping must not leak into Finance's core `FinanceOperation` contract; preserve its existing schema and key semantics.

## Example
`ExpenseModel.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;

final class ExpenseModel extends Model {
    protected $table = 'expenses';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'account_id', 'amount', 'currency'];
    protected $casts = ['amount' => 'integer'];
}
```

## Testing
Verify persistence mapping.
