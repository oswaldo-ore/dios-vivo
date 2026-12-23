# WHI01 — Modernize the new WhatsApp integration

## Objective
Improve only the new Gateway-backed WhatsApp integration and direct dependencies approved by WHI00. Reuse correct components; do not rebuild the module or refactor unrelated Dios Vivo code.

## Prerequisites
- WHI00 accepted.
- Current Gateway REST route/DTO matrix approved.
- Login/PAT behavior follows the [delegated authentication plan](../../gateway-delegated-authentication/README.md); no duplicate auth implementation.


## Affected components

- `app/Modules/Gateway/Application/WhatsApp/**` and its direct contracts.
- `app/Modules/Gateway/Infrastructure/{Adapters,Clients,Repositories}/` and shared integration model where required.
- `app/Modules/Gateway/Presentation/Http/{Controllers,Middleware,Requests,Resources}/`.
- `resources/views/admin/gateway/whatsapp/index.blade.php`, `public/js/gateway-whatsapp.js`.
- `routes/web.php`, `config/gateway.php`, `app/Providers/AppServiceProvider.php`.
- Direct Gateway/WhatsApp Unit and Feature tests.

## Tasks

- [x] **WHI01-01 — Correct Action and repository responsibilities.**
  - Objective: make each lifecycle operation a focused use case; remove direct Eloquent/DB access from Actions and keep persistence in repositories.
  - Depends on: WHI00-02
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: no; lifecycle services, locks and persistence are shared.
  - Required reading: Action, repository contract, Repository artifact specs and source audit.
  - Affected flows: create, account, QR, status, disconnect, reconnect and recovery.
  - Allowed scope: exact WhatsApp integration files marked MODIFY in INVENTORY.
  - Out of scope: Business WhatsApp, finance Actions, unrelated repositories and global transaction refactor.
  - Expected files / shared resources: `app/Modules/Gateway/Application/WhatsApp/**`, direct contracts and repositories.
  - Acceptance: Actions coordinate one use case; repositories expose specific persistence methods; no Action performs direct queries or owns ORM models; transaction boundaries preserve atomicity and lifecycle locking.
  - Required tests: focused Unit/Feature lifecycle and repository tests; rollback/concurrency tests where applicable.
   - Baseline discrepancy: the disconnect and reconnect Actions delegated the complete flow to `ChangeWhatsAppConnection::execute()`. Keep shared coordination, but return operation-specific decisions and results to their Actions per the Action and Application Service contracts.
   - Evidence: Actions own operation decisions and local transaction boundaries; persistence and row locking stay in the repository. The existing persisted creation reservation guards retries without an extra file record. The final lifecycle, panel and shared-settings run passed (95 tests, 733 assertions), including conflict reconciliation, timeout recovery and lock contention.

- [x] **WHI01-02 — Align DTO, Request, Resource and Controller boundaries.**
  - Objective: typed DTOs, validated Requests, stable Resources and thin Controllers for all six operations.
  - Depends on: WHI00-02, WHI00-03
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: no; shared response/error contracts and route wiring.
  - Required reading: relevant DTO, Request, Resource and Controller artifact specifications; dependency rules.
  - Affected flows: all six admin operations.
  - Allowed scope: new integration presentation/application boundary only.
  - Out of scope: legacy web controllers or generic HTTP conventions.
  - Expected files / shared resources: `app/Modules/Gateway/Presentation/Http/{Controllers,Requests,Resources}/`, WhatsApp DTOs and Actions.
  - Acceptance: Controllers invoke one Action; Requests validate only; Resources map responses; DTOs are typed/normalized; no business or persistence logic leaks into Presentation.
  - Required tests: request validation, HTTP Feature and DTO parity tests.
   - Evidence: lifecycle HTTP and provider request suites passed on isolated MySQL. Verified one Action per Controller, bodyless start, typed confirmation, no-store Resources and safe error envelopes. These suites were included in the focused 90-pass run below.

- [x] **WHI01-03 — Harden Gateway REST client and error mapping.**
  - Objective: centralize Gateway calls, reconcile exact route/DTOs and map transport/HTTP failures safely.
  - Depends on: WHI00-03
  - Complexity: high
  - Recommended agent: orchestrator
  - Parallelizable: no; one client and endpoint policy are authoritative.
  - Required reading: Client artifact, security standards and current Gateway contract evidence.
  - Affected flows: all six lifecycle operations.
  - Allowed scope: `GatewayRestAssistantClient.php`, `GatewayAssistantResponse.php`, `GatewayEndpoint.php` and direct tests/config.
  - Out of scope: direct Evolution calls, new Gateway endpoints or weakened transport controls.
  - Expected files / shared resources: centralized client, endpoint policy, response mapper and `config/gateway.php`.
   - Acceptance: exact methods/paths/headers/bodies/responses match Gateway source; TLS/host/IP pinning, bounded timeouts/responses, redirect rejection, correlation and redaction remain; uncertain mutations are reconciled, never blindly retried.
   - Required tests: HTTP fakes, error matrix, invalid host/IP/TLS/redirect, response-size and secret-redaction cases.
   - Evidence: `GatewayRestAssistantClientTest.php` passed (93 tests, 766 assertions), including HTTP fakes and loopback QR/settings ETag coverage. Exact routes and resources checked against the pinned source. Focused Gateway Unit, lifecycle backend/HTTP and provider request suites passed on isolated MySQL (90 passed, 1 skipped, 534 assertions): 409 reconciliation, ambiguous creation, durable guards and no replay. GD lacks optional WebP output in this lane.

- [x] **WHI01-04 — Render initial status and bound follow-up requests.**
   - Objective: render the selected account's state from one backend Gateway status read; avoid automatic browser requests on page load and polling while idle.
  - Depends on: WHI01-02, WHI01-03
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: no; Blade, JS and server response contract are one write set.
  - Required reading: panel-scope audit, existing WhatsApp view/JS and UI tests.
  - Affected flows: panel, create, account, QR, status, disconnect and reconnect.
   - Allowed scope: WhatsApp panel Blade/JS, status and panel Actions, direct DTO/Request/Resource/Controller mapping and tests.
   - Out of scope: legacy Business views/assets, unrelated admin redesign, new Gateway routes and push transports.
   - Expected files / shared resources: existing panel, status and browser artifacts and direct tests.
   - Acceptance: the WhatsApp tab reads status once on the backend for a selected account; it does not read settings for other tabs. JavaScript starts idle. QR is requested only on explicit start or QR action. Read-only status checks run only while a QR is visible and linking is pending, or to confirm an explicit disconnect/reconnect. Stop checks on completion, close/cancel, page exit, error or deadline; never overlap requests or request fresh QR on a status tick.
   - Required tests: exact Gateway request count and server-rendered state; deterministic browser coverage for idle, QR, close/cancel, deadline and bounded mutation confirmation.
   - Evidence: 108 offline PHP tests passed across the updated lifecycle, HTTP, panel, settings, provider and DTO-parity suites (840 assertions). HTTP fakes verified one Gateway status GET for initial selected-account render and for each explicit status request, and zero reads for an unselected account. All 26 browser scenarios passed, including idle, visible QR, cancellation, deadline and authoritative no-op results.

- [x] **WHI01-05 — Preserve admin security and lifecycle durability.**
  - Objective: verify server-side role/enablement, CSRF, recent password confirmation, private persistent storage, locking and QR no-store.
  - Depends on: WHI01-01, WHI01-02, WHI01-04
  - Complexity: high
  - Recommended agent: orchestrator
  - Parallelizable: no; security/storage invariants cross all lifecycle paths.
  - Required reading: panel-scope audit, security standards, lifecycle lock and QR encoder specs.
  - Affected flows: all mutations and QR retrieval.
  - Allowed scope: new integration middleware, storage adapter, route middleware and config.
  - Out of scope: role definitions, global auth, Business WhatsApp permissions or production storage.
  - Expected files / shared resources: `RequireEnabledGatewayAdministrator.php`, `ProtectGatewayWhatsAppResponse.php`, `FileGatewayLifecycleLock.php`, `GatewayQrImageEncoder.php`, `routes/web.php`, `config/gateway.php`.
  - Acceptance: only approved existing admin role can mutate; CSRF and recent password checks remain; QR/sensitive responses are no-store; storage is private/persistent and safe across workers; no secrets/QR in logs.
  - Required tests: authorization, CSRF, password-age, no-store, lock contention, restart/cache-clear and redaction.
   - Evidence: lifecycle suites verified role/enablement, CSRF, password age, explicit confirmation, no-store, scope checks, redaction and durable pending records through cache clears and fresh adapters. Protected Business files and migrations have no diff.

## Phase Acceptance
- All six operations match verified Gateway contract.
- Architecture boundaries are respected.
- Security, idempotency, reconciliation and no-store guarantees remain.
- Legacy Business WhatsApp files/routes are unchanged.

## Blockers
- Gateway contract mismatch blocks only dependent client task.
- Storage/DDL requires separate approval and isolated rehearsal.

## New Gateway alignment
Use [current contract](../CONTRACT.md). Independent QR renewal is excluded; do not refactor renewal-only artifacts. Remove them during WHI02 after route/UI cutover. Protected MCP/login are separate blocked compatibility concerns, not WhatsApp prerequisites. Preserve security and reconcile uncertain mutations without assuming legacy provider idempotency.

## Execution order override
Execute WHI01-03 first (wire contract), then WHI01-01/02, WHI01-04 and WHI01-05. Do not preserve fictitious generation or old idempotency header. Adapt local uncertainty handling and tests; no automatic retry. Remove renewal-only artifacts in WHI02, not refactor them. Shared services remain.
