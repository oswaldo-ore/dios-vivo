# DV01 — WhatsApp administration in Dios Vivo

> **HISTORICAL / COMPLETED — NOT THE ACTIVE WHATSAPP PLAN.** DV01 records accepted prior implementation and test evidence. Future WhatsApp assistant changes must use [the new WhatsApp integration plan](../../whatsapp-integration/README.md). Do not copy this checklist or claim its historical tests were rerun.

Scope: Dios Vivo Laravel only. Gateway provides the external REST API and manages Evolution. Do not modify Gateway.
Objective: deliver exactly the six administrator functions below. This phase does not implement MCP configuration, finance Tools, Gemini, WhatsApp user login or user sessions.

## Tasks

- [x] **DV01-01 — Persist the minimum Gateway administration configuration.** The approved Laravel Schema Builder revision passed apply, rollback and reapply in disposable MySQL, including the singleton constraint, credential encryption and preservation of unrelated data (1 Pest test, 29 assertions).
- [x] **DV01-02 — Implement the Gateway REST client.** The dedicated port covers all six routes with exact host/IP pins, TLS verification, bounded timeouts/responses, no redirects or automatic mutation retries, scope validation, correlation IDs and redacted errors. The confirmed E.164 bound and QR state enum are enforced. Laravel HTTP fakes passed **75 tests / 477 assertions**. The live Gateway was not contacted.
- [x] **DV01-03 — Build the Dios Vivo administrator panel.** The dedicated Laravel panel and lifecycle routes require an enabled, non-deleted administrator. Browser mutations require CSRF, and disconnect/reconnect require explicit confirmation and a password confirmation no more than five minutes old. The isolated MySQL panel and HTTP suite passed **42 tests / 175 assertions**.
- [x] **DV01-04 — Complete the six WhatsApp lifecycle functions.** The panel shows the selected assistant, starts its connection, displays and renews the transient Gateway QR, polls Gateway for actual state, and disconnects or reconnects after confirmation. Start reuses the durable creation key; uncertain lifecycle operations require authoritative status evidence before another mutation. Unit and Feature verification passed in the guarded offline runtime.

### DV01-01 preflight

- Read-only SQL with the dedicated `dios_vivo_test` account confirmed MySQL 8.0.46, InnoDB, strict SQL mode and privileges limited to `dios_vivo_testing`. The guarded Laravel bootstrap reached the same schema and account. The container has no published ports or external network. `gateway_integrations` is absent; the baseline contains 22 recorded migrations and no users, ledger movements or businesses. MySQL prepared and deallocated the exact `CREATE TABLE` statement without executing it.
- The offline runtime confirmed PHP 8.3.37, Laravel 13.46.0, Pest 4.7.8 and installed package references matching `composer.lock`. `php vendor/bin/pest tests/Unit/TestingBootstrapGuardTest.php` passed (21 tests, 21 assertions).
- Files: [`2026_12_12_000002_create_gateway_integrations_table.php`](../../../../database/migrations/2026_12_12_000002_create_gateway_integrations_table.php) (approved SHA-256 `cc426b3f8f18a665a16fa849bc9394ec490b8b2db941cc2edf47cf8ca6f428a5`), `app/Modules/Gateway/Infrastructure/Models/GatewayIntegration.php` and `tests/Feature/Gateway/GatewayIntegrationStorageTest.php`. All passed PHP lint.
- `DV01_01_DDL_APPROVED=1 php vendor/bin/pest tests/Feature/Gateway/GatewayIntegrationStorageTest.php --do-not-cache-result --colors=never` passed for the original SQL revision in the offline MySQL lane (1 test, 29 assertions). The test removed its table and synthetic row after verifying reapply. No production DDL was run.
- Revised candidate SHA-256: `1bf28fa7456b6a1d0a88db540b256bea33b3ee2b6f45044fa2807309a7f0ae74`. Laravel Schema Builder defines all columns and keys; only the enforced MySQL `CHECK` uses SQL because `Blueprint` has no equivalent. PHP lint passed. Laravel compiled both statements in pretend mode and isolated MySQL prepared/deallocated each without execution. The existing isolated table from regression runs is empty; use a clean disposable baseline for the approved rehearsal.
- The revised migration passed `GatewayIntegrationStorageTest.php` with `DV01_01_DDL_APPROVED=1` against a clean MySQL 8.0.46 instance with networking disabled and the 22 baseline migrations applied first (1 test, 29 assertions). The disposable instance was removed on completion.

### DV01-02 verification

- Files: `app/Modules/Gateway/Application/Contracts/GatewayAssistantClient.php`, `Application/Exceptions/GatewayAssistantException.php`, `Application/WhatsApp/DTOs/GatewayAssistantConfiguration.php` and `Infrastructure/Clients/{GatewayRestAssistantClient,GatewayEndpoint,GatewayAssistantResponse}.php` under the same module; `app/Shared/DTOs/BaseDTO.php`, `app/Providers/AppServiceProvider.php`, `config/gateway.php` and `tests/Feature/Gateway/GatewayRestAssistantClientTest.php`.
- `php vendor/bin/pest tests/Feature/Gateway/GatewayRestAssistantClientTest.php` passed (75 tests, 477 assertions), including path/headers, failed transport and error mapping, scope mismatches, byte caps, QR-state and E.164 validation and phone redaction with PHP trace arguments enabled. PHP lint and whitespace checks passed. Runtime needs the verified origin and IP pins.
- Offline regression: `php vendor/bin/pest tests/Feature/ExampleTest.php` passed (1 test, 2 assertions). A guarded Laravel HTTP kernel probe confirmed `GET`/`DELETE /mcp/dios-vivo` return 405 and an unauthenticated `POST` returns 401. See phase acceptance for the broader regression.

### DV01-03 verification

- Files: the panel Action/DTO, repository, Requests/Resources/Controllers and authorization middleware under `app/Modules/Gateway/`; `app/Providers/AppServiceProvider.php`, `routes/web.php`, the admin and password-confirmation views under `resources/views/`, `public/js/gateway-whatsapp.js` and the two `tests/Feature/Gateway/WhatsApp{Panel,LifecycleHttp}Test.php` suites.
- Offline MySQL: `php vendor/bin/pest tests/Feature/Gateway/WhatsAppPanelTest.php tests/Feature/Gateway/WhatsAppLifecycleHttpTest.php --do-not-cache-result --colors=never` passed (42 tests, 175 assertions). Coverage includes unconfigured panel, role/enablement checks, no secret or business-row side effects, real CSRF middleware and recent password plus explicit confirmation. No live Gateway requests.

## Architecture boundary

See the [DV01-03 scope audit](../audits/DV01_PANEL_SCOPE.md) for the role mapping and view composer exceptions.

Create the Gateway integration module incrementally only when each artifact is needed. Keep Controllers thin (one Action call), Requests separate, Resources separate, one Action per use case, repository contracts separate from Eloquent repositories, and the REST client separate from business Actions. No monolithic GatewayService, direct HTTP in controllers, Eloquent in Actions, or unrelated legacy refactor.

### DV01-03 menu verification

- Initial provisioning and the current account API are specified in the [operations runbook](../RUNBOOK.md#configuration) and [provider ownership refactor](../WHATSAPP_PROVIDER_OWNERSHIP.md).
- The owner confirmed that only the existing administrator role (`rol_id = 1`) may manage the WhatsApp assistant or any future MCP configuration UI. MCP client authentication remains separate from web administrator authorization.
- The WhatsApp menu uses the shared panel authorization and the existing `User::isAdmin()` rule (role `1`) for enabled accounts. The menu shows a WhatsApp icon. `php vendor/bin/pest tests/Feature/Gateway/WhatsAppPanelTest.php --do-not-cache-result --colors=never` passed (17 tests, 93 assertions).
- `app/Modules/Accounts/Domain/Enums/UserRole.php` now defines `Admin = 1`; `app/Models/User.php` uses it for `isAdmin()` and legacy administrator queries. `tests/Unit/UserRoleTest.php` checks integer and legacy string IDs and rejects other roles. The guarded rerun of the role, WhatsApp panel/lifecycle HTTP, user management and MCP endpoint tests passed (68 tests, 273 assertions). No schema or MCP route change was needed.

### Targeted Gateway contract confirmation

Owner-authorized read-only inspection confirmed `connection-qr.dto.ts` uses the same four-state enum as status. `evolution.provider.ts:281–292,406–415` forwards a nonempty image/base64 or raw QR payload; both representations need local, transient rendering. `connect-instance.action.ts:33–67,81–87` reconciles via the same creation key and rejects a changed phone/server. `reconnect-instance.action.ts:26–41` attempts the provider call only when disconnected and advances generation after the provider call returns. A timeout may therefore precede generation advancement; unchanged status is not proof that reconnect was never attempted. No Gateway service was run.

### Lifecycle storage prerequisite

`GATEWAY_LIFECYCLE_PATH` (default `storage/app/gateway-lifecycle`) must be private, persistent across deployments, and shared by all workers serving this integration. The filesystem must support `flock`, atomic rename and file/directory `fsync`. Preserve this directory and its stable lock file; it is outside the application cache. The Linux Docker lane supports these primitives. The native Windows PHP runtime cannot sync an open directory; run the lifecycle there through the Linux container rather than native PHP.

### DV01-04 verification

- Files: `app/Modules/Gateway/Application/WhatsApp/`, `Domain/{Contracts,Entities}/`, `Infrastructure/{Adapters,Repositories}/` and `Presentation/Http/` under the same module; `app/Exceptions/Handler.php`, `app/Providers/AppServiceProvider.php`, `routes/web.php`, `config/gateway.php`, `resources/views/admin/gateway/whatsapp/index.blade.php`, `public/js/gateway-whatsapp.js`, `composer.{json,lock}` and the Gateway Feature/Unit tests.
- `WhatsAppLifecycleBackendTest.php` passed in isolated MySQL (17 tests, 252 assertions), including duplicate and timeout reconciliation, persistent attempts surviving a Laravel cache clear, and interleaved QR/lifecycle requests. The final panel and lifecycle HTTP rerun passed (42 tests, 175 assertions), including authorization, CSRF, confirmation, real state from REST fixtures, PNG/no-store and errors without sensitive data.
- `node --check public/js/gateway-whatsapp.js` and a synthetic DOM/fetch probe passed: start, CSRF, password-confirmation redirect, stale QR removal after a failed renewal and QR removal after a connection generation change. Composer validation and locked PHP 8.3 platform checks passed.

## Explicit exclusions

No MCP connection panel/provisioning, Sanctum technical principal, actor assertion, finance Tools, Gemini runtime, webhook receiver, WhatsApp sender linking, challenge/code, 24-hour session or Gateway code/plan changes.

## Exit criteria

An authorized Dios Vivo administrator can perform all six functions through the panel using the external Gateway API. The QR and state shown come from Gateway responses, credentials never reach the browser/logs, and isolated Unit/Feature tests pass. This phase does not require a real WhatsApp E2E; the owner performs it separately.

**Accepted locally.** The guarded Linux/PHP 8.3 and MySQL 8.0.46 regression (`php vendor/bin/pest --do-not-cache-result --colors=never --compact`) passed **301 tests / 1,438 assertions**, with two skips: the migration rehearsal run separately (including a successful rerun of the approved Schema Builder revision) and an optional GD codec unavailable in the Docker image. The phase used synthetic Gateway responses. Live activation still needs the verified HTTPS origin and IP pins, the server-side singleton configuration, persistent lifecycle storage and separate owner-run E2E. Next phase: DV02.
