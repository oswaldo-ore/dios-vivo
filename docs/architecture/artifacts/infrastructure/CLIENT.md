# CLIENT

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Clients/`

## Rules
- Use trusted configured endpoints, timeouts and validated responses.
- Do not expose credentials or retry non-idempotent requests blindly.

## Example
`ExchangeRateClient.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Clients;
use Illuminate\Http\Client\Factory;

final readonly class ExchangeRateClient {
    public function __construct(private Factory $http, private string $url) {}
    public function rates(): array {
        return $this->http->timeout(5)->get($this->url)->throw()->json();
    }
}
```

## Testing
Fake HTTP and verify errors.
