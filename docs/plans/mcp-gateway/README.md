# Dios Vivo — WhatsApp and MCP finance integration

Status: **DV01–DV05 accepted locally.** Live Gateway parity, owner-run E2E and release authorization remain open. Task acceptance is recorded in the phase checklists.
Owner: Dios Vivo (Laravel). Gateway (NestJS) is an external dependency; this repository does not implement or modify Gateway.

## Objective

Deliver in Dios Vivo, in this order:
1. Administrator management of the WhatsApp assistant through Gateway REST.
2. The minimum trusted Gateway identity adapter needed to resolve the real existing Dios Vivo user for each MCP request.
3. All five finance MCP Tools fully functional, including real ledger persistence for income and expense.
4. A stable, tested Dios Vivo MCP endpoint and compatibility fixtures for the external Gateway/Gemini client.
5. Final acceptance and operational readiness.

## Confirmed scope and exclusions

- WhatsApp administration in Dios Vivo is exactly: panel, start connection, show QR, show connection status, renew QR, disconnect and reconnect.
- Gateway owns Evolution, provider sessions, webhooks, WhatsApp conversation, Gemini, user linking/challenge/code and the fixed 24-hour WhatsApp session. Those are external Gateway responsibilities and are assumed to work according to the shared contract. Do not implement or modify them in this repository.
- Dios Vivo owns its Laravel admin panel, Gateway REST client, MCP endpoint, technical service authentication, verification of Gateway's signed actor assertion, resolution of the existing Laravel user, finance Tools, financial rules and persistence.
- The identity foundation required before Tools is not the WhatsApp login flow. It is the Laravel-side trust boundary that validates Gateway's already-authenticated actor assertion and resolves its canonical externalSubject to an enabled users.id.
- Implement all five Tools as complete use cases: list_categories, get_balance, list_movements, register_income, register_expense. Both write Tools persist to the existing ledger and attribute every movement to the resolved existing user.
- books.user_id remains non-nullable. Do not change it to nullable, use a fake/default user, or attribute operations to the technical Gateway principal.
- No Gemini runtime, WhatsApp conversation orchestration, QR provider logic, user challenge/code/session implementation, Gateway code, Gateway plan execution, or direct Gateway database access in Dios Vivo.
- The external Gateway authentication is assumed to provide a valid signed identity. Dios Vivo must verify it; it must not trust unsigned user IDs, Gemini arguments, or the Sanctum technical token owner.
- No broad legacy refactor. Migrate only directly affected files and preserve existing HTTP behavior.

## Delivery sections — one authoritative checklist each

| Order | Authoritative phase | Scope | Original task IDs retained |
| --- | --- | --- | --- |
| 0 | [Discovery and contract closure](phases/DV00_DISCOVERY.md) | Reuse completed audits; align contract and scope. No new audit. | DV00-01–04 |
| 1 | [WhatsApp administration](phases/DV01_WHATSAPP_INTEGRATION.md) | Only the six Dios Vivo admin functions through Gateway REST. | DV01-01–04, DV02-01–02 |
| 2 | [Gateway identity adapter](phases/DV02_GATEWAY_IDENTITY.md) | Technical MCP principal, signed actor verification, externalSubject resolution, replay protection and request-scoped user. No WhatsApp login flow. | DV01-02, DV04-01–05 |
| 3 | [Five finance Tools](phases/DV03_FINANCIAL_WRITES.md) | All three reads and both writes fully implemented and registered; writes persist to the real existing ledger. | DV05-01–04, DV06-01–05 |
| 4 | [MCP client compatibility](phases/DV04_MCP_COMPATIBILITY.md) | Dios Vivo endpoint/protocol/tool compatibility fixtures for the external Gateway/Gemini client. No Gemini implementation or Gateway changes. | DV02-05, relevant DV07-01/04 |
| 5 | [Acceptance and operations](phases/DV05_ACCEPTANCE_OPERATIONS.md) | Laravel regression, security, external contract parity evidence, user-run E2E and release readiness. | DV07-02–06, DV08-01–04 |

Applicable original DV task IDs are retained for traceability. Original DV03 link/code/session implementation tasks are intentionally excluded from Dios Vivo because Gateway owns them; the table above defines the new execution order. Each task has one authoritative checklist in its phase file. Do not recreate removed legacy plans or duplicate checklists.

## Normative documents

- [WhatsApp provider ownership](WHATSAPP_PROVIDER_OWNERSHIP.md): separately authorized joint implementation and its account-based contract; tracked independently of the original DV01 acceptance.

- [CONTRACT.md](CONTRACT.md): Dios Vivo implementation contract and external Gateway boundary.
- [EXECUTION.md](EXECUTION.md): execution authorization, read-only Gateway preflight, test and safety rules.
- [GATEWAY_PLAN.md](GATEWAY_PLAN.md): handoff/reference for the separate Gateway repository only; not executable by Dios Vivo agents.
- [CONTRACT_SCHEMA_AND_VERIFICATION.md](references/CONTRACT_SCHEMA_AND_VERIFICATION.md): staged Dios Vivo schema changes and verification.
- [GATEWAY_AUTHENTICATION.md](references/GATEWAY_AUTHENTICATION.md): read-only evidence about the external Gateway implementation.
- [HISTORY.md](HISTORY.md) and [audits/](audits/): retained evidence. Do not repeat completed audits unless new evidence invalidates them.

## Cross-repository project provisioning

The next project-provisioning and authentication work is coordinated by the [Gateway ↔ Dios Vivo project integration master plan](../gateway-project-integration/README.md). Its shared contracts and Gateway/Dios Vivo subplans are authoritative for the new project token, keyless REST routes, Sanctum PAT provisioning, HMAC configuration and legacy cleanup. This work is separate from the already accepted DV01–DV05 finance/MCP delivery checklists; do not duplicate those checklists or reinterpret their historical acceptance.

The updated [Gateway integration audit](audits/DV00_GATEWAY_CONTRACT.md) is the current-main evidence baseline. The older Gateway-specific statements in the v1.0 contract and historical reference docs must be treated as superseded for the project REST authentication/provisioning topics covered by the new master plan until their final implementation contract is approved.

## Architecture constraints

- Laravel 13 / PHP 8.3; preserve accepted upgrade and MCP infrastructure.
- One native MCP server and one canonical endpoint: /mcp/dios-vivo.
- Tool → validated DTO → Action → repository contract → infrastructure. Tools contain no Eloquent, direct DB, or finance rules. Actions depend on contracts, repositories own Eloquent, and clients own HTTP.
- Controllers invoke one Action. One file per Action, DTO, Request, Resource and Job responsibility. Split complex Actions into focused private methods/use-case collaborators; no giant integration service.
- Keep the Gateway technical principal separate from the per-request financial user. Never mutate global Laravel Auth or cache actor identity in a singleton.
- Existing ledger and books.user_id remain authoritative. No per-user ledger, new role system, duplicate finance ACL or manual per-tool approval catalog.
- Unit and Feature tests are performed during implementation using isolated DBs, synthetic identities and mocked external services. The owner performs real E2E tests.
- No merge, deployment, production data access or live WhatsApp test is implied.

## Current authorization

The owner authorized continuous local execution of DV01–DV05 in delivery order and confirmed isolated verification of the revised DV01-01 migration. Subsequent migrations still require their task-specific preflight and explicit approval before DDL. Live Gateway calls, changes to Gateway, live E2E, production access, remote commit/push, merge and deployment require separate authorization.
