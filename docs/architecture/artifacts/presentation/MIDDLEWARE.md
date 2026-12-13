# MIDDLEWARE

## Quick Contract

- **Layer / location:** Presentation / `app/Modules/{Module}/Presentation/Http/Middleware/`.
- **Purpose:** Apply cross-cutting HTTP transport concerns around request handling.
- **Input / output:** HTTP request / pass-through response or transport rejection.
- **Dependencies:** Framework middleware contract and constructor-injected services where needed.
- **Allowed:** Authentication/transport checks not adequately covered by built-in middleware.
- **Forbidden:** Business use-case orchestration, persistence workflows or domain rules.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Middleware/`

## Naming Convention

- **File / class:** Name the middleware for its behavior (for example, `RequireIdentity.php` / `RequireIdentity`); retain an established class name rather than adding a redundant suffix.
- **Namespace:** `App\Modules\{Module}\Presentation\Http\Middleware`.
- **Framework entry point:** Preserve the required `handle()` method signature; request/next/response variables follow the general naming standard.

## Rules
- Use built-in authentication middleware when sufficient.
- Cross-cutting transport concerns only.

## Example
`RequireIdentity.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireIdentity {
    public function handle(Request $request, Closure $next): Response {
        abort_unless($request->user(), 401);
        return $next($request);
    }
}
```

## Testing
Test rejection and pass-through.
