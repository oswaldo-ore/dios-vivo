# MODEL

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Models/`

## Rules
- Persistence only; reuse legacy models where possible.
- Schema and casts must match audited database.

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
