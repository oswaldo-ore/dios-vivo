# TEST

## Quick Contract

- **Layer / location:** Tests / `tests/{Unit,Feature,Integration,Architecture}/`.
- **Purpose:** Verify behavior, boundaries, compatibility and architectural constraints.
- **Framework:** Pest syntax for all listed test types.
- **Allowed:** Isolated production-equivalent database engine, synthetic fixtures, mocks/fakes and fail-closed external-service isolation.
- **Required coverage:** Actions, permissions, isolation, rollback, idempotency and HTTP/MCP contracts as applicable.
- **Forbidden:** Production data/credentials, unexpected external requests or weakened assertions hiding regressions.
- **Evidence:** Record actual commands and results; follow the full Testing Strategy.

## Location
`tests/{Unit,Feature,Integration,Architecture}/`

## Rules
- Follow [testing strategy](../../TESTING_STRATEGY.md); mock external services and block unexpected external requests.
- Write Unit, Feature, Integration and Architecture tests in Pest syntax.
- Characterize critical legacy behavior before upgrading.
- Use isolated production-equivalent database engine and synthetic fixtures; guard against production access.
- Test Actions, permissions, isolation, rollback and idempotency; test HTTP/MCP contracts separately.
- Never weaken assertions to hide regressions. Record actual commands and results.

## Example
```php
<?php
declare(strict_types=1);

use App\Modules\Finance\Domain\ValueObjects\Money;

it('rejects a non-positive amount', function () {
    new Money(0, 'BOB');
})->throws(InvalidArgumentException::class);
```
