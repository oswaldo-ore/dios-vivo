# TEST

## Location
`tests/{Unit,Feature,Integration,Architecture}/`

## Rules
- Follow [testing strategy](../../TESTING_STRATEGY.md); mock external services and block unexpected external requests.
- Characterize critical legacy behavior before upgrading.
- Use isolated production-equivalent database engine and synthetic fixtures; guard against production access.
- Test Actions, permissions, isolation, rollback and idempotency; test HTTP/MCP contracts separately.
- Never weaken assertions to hide regressions. Record actual commands and results.

## Example
```php
<?php
declare(strict_types=1);
namespace Tests\Unit\Modules\Finance;
use App\Modules\Finance\Domain\ValueObjects\Money;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;
final class MoneyTest extends TestCase {
    public function testRejectsNonPositiveAmount(): void {
        $this->expectException(InvalidArgumentException::class);
        new Money(0, 'BOB');
    }
}
```
