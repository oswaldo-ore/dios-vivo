# CACHE ADAPTER

## Quick Contract

- **Layer / location:** Infrastructure / `app/Modules/{Module}/Infrastructure/Cache/`.
- **Purpose:** Implement caching mechanics for a capability or Application port.
- **Dependencies:** Injected cache API and framework-free port where applicable.
- **Allowed:** Explicit TTL, key scope and invalidation policy.
- **Forbidden:** Blindly caching authorization decisions or placing business rules in cache mechanics.
- **Special:** Implement an Application port when consumed by an Action.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
infrastructure. `app/Modules/{Module}/Infrastructure/Cache/`

## Naming Convention

- **File / class:** `{Capability}Cache.php` / `{Capability}Cache` (for example, `ExchangeRateCache`).
- **Namespace:** `App\Modules\{Module}\Infrastructure\Cache`.
- **Methods and properties:** Name cache operations for the capability, not for a caller or transport; follow the general naming standard.

## Rules
- Implement an application port when consumed by an Action.
- Define TTL, key scope and invalidation; never cache authorization blindly.

## Example
`ExchangeRateCache.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Cache;
use Illuminate\Contracts\Cache\Repository;

final readonly class ExchangeRateCache {
    public function __construct(private Repository $cache) {}
    public function get(string $currency): mixed {
        return $this->cache->get('rates:'.$currency);
    }
}
```

## Testing
Test cache isolation and expiry.
