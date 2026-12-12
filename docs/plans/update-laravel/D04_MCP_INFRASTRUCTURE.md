# D04 — Laravel MCP MVP foundation

## Objective
Install the compatible official SDK and expose one authenticated remote Streamable HTTP Server with explicit native Tool registration, safe errors and verifiable protocol behavior.

## Prerequisites
D03 accepted; execution authorized. Read [MCP_SERVER_PLAN.md](MCP_SERVER_PLAN.md) and the official Laravel MCP documentation.

## Foundation invariants
- Use the official Composer-locked `laravel/mcp` SDK. Do not implement a custom JSON-RPC transport, Tool registry, catalogue or discovery layer.
- Expose exactly one remote endpoint: `/mcp/dios-vivo`, registered through the official `routes/ai.php`.
- Keep exactly one application Server class: `App\Mcp\Presentation\Servers\McpServer`, extending `Laravel\Mcp\Server`.
- Register Tools explicitly in `McpServer::$tools`; SDK discovery and `tools/list` are authoritative.
- Keep the endpoint authenticated with the existing Sanctum integration. Do not add OAuth, Passport or a second identity system.
- Keep server metadata and instructions stable and purpose-specific.
- Return safe protocol errors and redacted correlation logs. Never expose tokens, stack traces, vendor paths or request payloads.

## Task dependency sequence
| Task | Depends on | Status |
| --- | --- | --- |
| D04-01 | D03 accepted | Complete |
| D04-02 | D04-01 | Complete |
| D04-03 | D04-02 | Complete |
| D04-04 | D04-03 | Complete |
| D04-05 | D04-04 | Complete |

## Tasks
- [x] D04-01 — Verify SDK compatibility and install
  - Depends on: D03 accepted.
  - Required reading: [MCP_SERVER_PLAN.md](MCP_SERVER_PLAN.md), `docs/architecture/MCP.md`.
  - Scope: check PHP/Laravel constraints against the target and Composer lock; install `laravel/mcp` without platform bypasses; record the exact version and API source.
  - Acceptance: Composer checks and SDK boot tests pass.
  - Verification: locked install, platform check, locked audit and guarded application boot in the isolated PHP 8.3 runtime.
  - Evidence: Locked `laravel/mcp` 1.4.0 (PHP `^8.2`, Illuminate `^12.41.1|^13.0`) and its `symfony/yaml` dependency; existing package versions unchanged. Lock validation, isolated install, PHP 8.3.37 platform checks and locked audit passed. The guarded application boot loaded the official `McpServiceProvider`, `Server` and `Tool`, and Artisan listed the server/tool generators. Installed provider source registers `ai-routes` publication and loads `routes/ai.php`; `Registrar::web` registers Streamable HTTP.
- [x] D04-02 — Register the central Server and HTTP route
  - Depends on: D04-01.
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/presentation/MCP_SERVER.md`, `docs/architecture/DEPENDENCY_INJECTION.md`.
  - Scope: publish the official `routes/ai.php`; configure one Streamable HTTP endpoint and the single `McpServer` (extending `Laravel\Mcp\Server`). Verify the `app/Mcp/Presentation/Servers` custom location against PSR-4, SDK discovery and the generator. The Laravel generator defaults to `app/Mcp/Servers`; do not create a duplicate Server.
  - Acceptance: authenticated `initialize` and `tools/list` work; registration is documented.
  - Verification: `route:list` plus isolated Pest tests for guest denial and authenticated `initialize`/`tools/list`.
  - Evidence: Official `routes/ai.php` registers `/mcp/dios-vivo` with `auth:sanctum` and the single PSR-4 `App\Mcp\Presentation\Servers\McpServer`. `route:list` confirmed SDK methods; two isolated Pest tests passed (11 assertions), including guest denial and authenticated `initialize`/empty `tools/list`. Keep the registered class in `Presentation/Servers`; the SDK generator's default `App\Mcp\Servers` is not a second application server.
- [x] D04-03 — Define metadata and safe errors
  - Depends on: D04-02.
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/presentation/MIDDLEWARE.md`.
  - Scope: server name/instructions; safe error mapping; redacted correlation logging.
  - Acceptance: purpose is clear; no secrets or internal traces exposed.
  - Verification: isolated Pest tests for guest denial, authenticate/discover, method-not-found correlation and an escaped exception with log capture.
  - Evidence: `McpServer` keeps `Dios Vivo`/`1.0.0` and states it is the authenticated MCP access to Dios Vivo with only explicitly registered tools. `CorrelateMcpErrors` runs after `auth:sanctum`, creates one correlation id as log-only context, returns generic JSON-RPC `-32603` with `error.data.correlation_id` for escaped exceptions, annotates SDK error responses without changing protocol messages, strips leaked internal-error details, and logs only the method, error code and correlation id. Four isolated Pest tests passed (49 assertions): guest denial, authenticated initialize/tools-list, correlated method-not-found, and a simulated escaped exception whose token/vendor path never reached the response or logs.
- [x] D04-04 — Add a harmless smoke Tool
  - Depends on: D04-03.
  - Required reading: `docs/architecture/artifacts/presentation/TOOL.md`.
  - Scope: one Tool file in `app/Mcp/Presentation/Tools`; explicit registration; remove or replace during D06.
  - Acceptance: `tools/call` works without database mutation or external side effects.
  - Verification: authenticated HTTP `tools/call` and SDK testing API execution; assert fixed response and unchanged database state.
  - Evidence: `App\Mcp\Presentation\Tools\SmokeTestTool` is explicitly registered in `McpServer::$tools` as read-only `smoke_test`. It returns fixed text only, with no database, external request or write. HTTP `tools/call` and the SDK testing API both executed it successfully. It remains registered only until D06-01 replaces it.
- [x] D04-05 — Verify SDK tests, discovery, injection and Inspector
  - Depends on: D04-04.
  - Required reading: `docs/architecture/TESTING_STRATEGY.md`, `docs/architecture/artifacts/testing/TEST.md`, `docs/plans/update-laravel/RUNTIME_SETUP.md`.
  - Scope: exercise the SDK testing API and MCP Inspector; verify initialization, discovery and execution; verify custom namespace discovery and constructor injection against the installed SDK source.
  - Acceptance: initialization, discovery, dependency resolution and execution evidence recorded.
  - Verification: full MCP Pest file in the isolated PHP 8.3 runtime plus MCP Inspector `initialize`, `tools/list` and `tools/call`; verify the installed SDK container-resolution source.
  - Evidence: Five isolated MCP Pest tests passed (60 assertions), including SDK discovery/execution. The installed SDK resolves Tool instances with the Laravel container (`ServerContext`/`PendingTestResponse` use `Container::make`) and invokes `handle` through `Container::call`, so constructor and method injection are supported; the smoke Tool has no dependencies and is intentionally trivial. MCP Inspector 2.13.0 CLI against a disposable authenticated local endpoint returned `Dios Vivo`/`1.0.0` and the purpose instructions on `initialize`, listed only `smoke_test` on `tools/list`, and returned `Dios Vivo MCP smoke test succeeded.` on `tools/call`. The disposable app/DB containers and temporary token were removed.

## Exclusions
No custom catalogue, ToolSearch, Resources, Prompts, Apps, Skills, streaming, local STDIO, Gateway, WhatsApp or production exposure. No second Server and no second authentication system.

## Acceptance
Accepted. All five tasks are verified; the endpoint remains authenticated and isolated; only explicitly registered Tools are discoverable.
