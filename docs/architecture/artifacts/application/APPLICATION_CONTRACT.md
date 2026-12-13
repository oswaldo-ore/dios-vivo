# APPLICATION CONTRACT

## Quick Contract

- **Layer / location:** Application / `app/Modules/{Module}/Application/Contracts/`.
- **Purpose:** Define framework-independent technical ports required by use cases.
- **Input / output:** Typed, use-case-oriented arguments and results.
- **Dependencies:** Framework-free PHP/domain types only.
- **Allowed:** Contracts for transactions, dispatch and other technical capabilities required by Application.
- **Forbidden:** Laravel, Eloquent, DB, MCP, HTTP, Gateway, queue SDK or other transport/framework types.
- **Implementation:** Infrastructure adapters implement the ports; composition roots bind implementations.
- **Special:** Search ports belong in Application only when specific to an Application use case; transaction ownership and repository mechanics follow the detailed rules.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
application. `app/Modules/{Module}/Application/Contracts/`

## Naming Convention

- **File / interface:** `{Capability}Interface.php` / `{Capability}Interface` (for example, `TransactionManagerInterface`).
- **Namespace:** `App\Modules\{Module}\Application\Contracts`.
- **Methods:** Name operations for the technical capability; use typed, framework-free signatures and follow the general naming standard.
- **Rule:** New interfaces use the `Interface` suffix; preserve established external/legacy names.

## Rules
- Define technical ports needed by use cases.
- No framework types in ports.
- Repository-search framework behavior belongs in Infrastructure; Application ports stay framework-free and expose only use-case needs.
- An Application transaction port exposes the use-case boundary (for example, `run(Closure $operation): mixed`); its Infrastructure adapter manages the database transaction and any required technical locks. Actions own the steps inside the callback. Repositories own SQL and lock mechanics, not use-case transaction orchestration.

## Example
`TransactionManagerInterface.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Application\Contracts;
use Closure;

interface TransactionManagerInterface {
    public function run(Closure $operation): mixed;
}
```

Dios Vivo keeps a single shared `Business` row for the whole application. Repositories read or lock the first active business by ascending id; writes still require that row to exist. `BaseRepository::run()` provides a generic transaction boundary on the repository connection, so an Action can run its steps across several repositories atomically. A dedicated transaction adapter per use case is unnecessary; do not introduce one without a real requirement.

## Testing
Verify adapter behavior.
