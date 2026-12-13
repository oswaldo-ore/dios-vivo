# JOB

## Quick Contract

- **Layer / location:** Presentation / `app/Modules/{Module}/Presentation/Jobs/`.
- **Purpose:** Adapt queued delivery to an Application Action or Workflow.
- **Input:** Serializable payload only.
- **Dependencies:** Laravel resolves services in `handle()`; constructor must not serialize services/repositories.
- **Allowed:** One responsibility, delegate to Action, retry/delivery mechanics and trusted execution-context resolution.
- **Forbidden:** Business use-case implementation, serialized service objects or arbitrary actor ID as authority.
- **Special:** Reauthorize trusted actor at execution; define retry and persistent idempotency before writes.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Jobs/`

## Naming Convention

- **File / class:** `{Purpose}Job.php` / `{Purpose}Job` (for example, `ImportExpenseJob`).
- **Namespace:** `App\Modules\{Module}\Presentation\Jobs`.
- **Payload properties:** Do not apply the DTO snake_case exception to Job properties; use the general PHP property naming standard (for example, `$serverOwnedContextReference`).
- **Lifecycle:** Preserve Laravel's `__construct()` and `handle()` method names; inject runtime services into `handle()` as required.

## Rules
- Serialization exception: constructor receives payload only; Laravel resolves services in handle(). Never serialize repositories or service objects.
- One job per responsibility; delegate to Action.
- Coordinator belongs in Application/Workflows; dispatch through port.
- Reauthorize trusted actor on execution; define retry and persistent idempotency before enabling writes.
- A possible Finance Job consumer stores only a server-owned durable execution-context reference, resolves it server-side during handling, and invokes the same `RegisterIncomeAction`/`RegisterIncomeDTO` as MCP. This is illustrative, not a current production Job. Never serialize an arbitrary actor ID as authority or accept an operation enum from payload.

## Example
`RegisterIncomeJob.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Jobs;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Modules\Finance\Application\Movements\Actions\RegisterIncomeAction;
use App\Modules\Finance\Application\Movements\DTOs\RegisterIncomeDTO;

final class RegisterIncomeJob implements ShouldQueue {
    use Queueable;
    public function __construct(public string $serverOwnedContextReference) {}
    public function handle(
        RegisterIncomeAction $action,
        TrustedExecutionContextResolver $contexts,
    ): void {
        $dto = $contexts->resolveRegisterIncome($this->server_owned_context_reference);
        $action->execute($dto);
    }
}
```

The resolved DTO contains trusted `FinancialActor` context and validated typed fields. This delegates a possible queued invocation; it adds no job orchestration or business policy. See the same Action's [MCP](TOOL.md) and possible [HTTP](CONTROLLER.md) consumers.

## Testing
Test dispatch, retry and duplicate delivery.
