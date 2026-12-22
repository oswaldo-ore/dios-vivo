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

- [ ] **WHI01-01 — Correct Action and repository responsibilities.**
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
  - Evidence: pending.

- [ ] **WHI01-02 — Align DTO, Request, Resource and Controller boundaries.**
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
  - Evidence: pending.

- [ ] **WHI01-03 — Harden Gateway REST client and error mapping.**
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
  - Evidence: pending.

- [ ] **WHI01-04 — Improve panel and browser states.**
  - Objective: clear states for unconfigured, disconnected, connecting, connected, QR loading/expired, failed and unknown outcomes.
  - Depends on: WHI01-02, WHI01-03
  - Complexity: medium
  - Recommended agent: worker-medium
  - Parallelizable: no; Blade, JS and server response contract are one write set.
  - Required reading: panel-scope audit, existing WhatsApp view/JS and UI tests.
  - Affected flows: panel, create, account, QR, status, disconnect and reconnect.
  - Allowed scope: new Gateway WhatsApp Blade/JS and direct presentation code.
  - Out of scope: legacy Business views/assets and unrelated admin redesign.
  - Expected files / shared resources: `resources/views/admin/gateway/whatsapp/index.blade.php`, `public/js/gateway-whatsapp.js` and direct tests.
  - Acceptance: UI reflects Gateway state, clears stale QR on failure/generation change, never displays credentials, handles errors without duplicate mutation and preserves navigation.
  - Required tests: Blade/HTTP Feature and deterministic browser-script tests.
  - Evidence: pending.

- [ ] **WHI01-05 — Preserve admin security and lifecycle durability.**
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
  - Evidence: pending.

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
