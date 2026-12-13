# CLIENT

## Quick Contract

- **Layer / location:** Infrastructure / `app/Modules/{Module}/Infrastructure/Clients/`.
- **Purpose:** Encapsulate outbound communication with an external service.
- **Dependencies:** Injected HTTP/client SDK and trusted configuration.
- **Allowed:** Validated requests/responses, bounded timeouts and safe technical error handling.
- **Forbidden:** Untrusted endpoints, credential exposure or blind retries of non-idempotent requests.
- **Consumers:** Infrastructure adapters/providers or other approved infrastructure collaborators.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Clients/`

## Naming Convention

- **File / class:** `{ExternalServiceOrCapability}Client.php` / matching class (for example, `ExchangeRateClient`).
- **Namespace:** `App\Modules\{Module}\Infrastructure\Clients`.
- **Methods and properties:** Describe remote operations, not business use cases; follow the general naming standard.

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
