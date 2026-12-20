# Dios Vivo — MCP finance integration (WhatsApp plan deprecated)

> **DEPRECATED — WHATSAPP SCOPE ONLY.** This folder remains the historical/active record for its MCP finance delivery. Its former WhatsApp administration checklist is no longer authoritative for future WhatsApp work. Use [the new WhatsApp integration plan](../whatsapp-integration/README.md). Do not deprecate or reopen the MCP/finance work recorded here.

Status: **DV01–DV05 accepted locally.** Live Gateway parity, owner-run E2E and release authorization remain open. Task acceptance is recorded in the phase checklists.
Owner: Dios Vivo (Laravel). Gateway (NestJS) is an external dependency; this repository does not implement or modify Gateway.

## Objective

Historical delivery included WhatsApp assistant administration recorded in DV01. Future WhatsApp assistant changes are owned by [the new plan](../whatsapp-integration/README.md). This folder remains the record for the MCP finance delivery: identity adapter, finance Tools, MCP compatibility and operational acceptance.

## Confirmed scope and exclusions

- Historical WhatsApp administration was delivered under DV01. Do not use this historical scope for new implementation; follow [the new WhatsApp integration plan](../whatsapp-integration/README.md).
- Gateway owns Evolution, provider sessions, webhooks, WhatsApp conversation, Gemini, user linking/challenge/code and the fixed 24-hour WhatsApp session. Those are external Gateway responsibilities and are assumed to work according to the shared contract. Do not implement or modify them in this repository.
- Historical DV01–DV05 delivery included the Laravel admin panel, Gateway REST client, MCP endpoint, technical service authentication and the former signed actor assertion. The current login/PAT handoff and MCP credential contract are owned by the [delegated authentication plan](../gateway-delegated-authentication/README.md). Dios Vivo continues to own finance Tools, financial rules and ledger persistence.
- Historical identity implementation used a Laravel-side signed-assertion verifier and externalSubject lookup. That mechanism is superseded; do not extend it. Follow the delegated PAT plan for current request identity and keep finance authorization/business rules in the existing Finance Actions.
- Implement all five Tools as complete use cases: list_categories, get_balance, list_movements, register_income, register_expense. Both write Tools persist to the existing ledger and attribute every movement to the resolved existing user.
- books.user_id remains non-nullable. Do not change it to nullable, use a fake/default user, or attribute operations to the technical Gateway principal.
- No Gemini runtime, WhatsApp conversation orchestration, QR provider logic, user challenge/code/session implementation, Gateway code, Gateway plan execution, or direct Gateway database access in Dios Vivo.
- The signed-identity statement above is historical and superseded by the delegated PAT contract. Never trust unsigned user IDs, Gemini arguments or the Sanctum technical token owner as a financial actor.
- No broad legacy refactor. Migrate only directly affected files and preserve existing HTTP behavior.

## Delivery sections — one authoritative checklist each

| Order | Authoritative phase | Scope | Original task IDs retained |
| --- | --- | --- | --- |
| 0 | [Discovery and contract closure](phases/DV00_DISCOVERY.md) | Reuse completed audits; align contract and scope. No new audit. | DV00-01–04 |
| 1 | [Historical WhatsApp administration](phases/DV01_WHATSAPP_INTEGRATION.md) | Accepted historical delivery only; new work is in [the new WhatsApp plan](../whatsapp-integration/README.md). | DV01-01–04, DV02-01–02 |
| 2 | [Gateway identity adapter](phases/DV02_GATEWAY_IDENTITY.md) | Technical MCP principal, signed actor verification, externalSubject resolution, replay protection and request-scoped user. No WhatsApp login flow. | DV01-02, DV04-01–05 |
| 3 | [Five finance Tools](phases/DV03_FINANCIAL_WRITES.md) | All three reads and both writes fully implemented and registered; writes persist to the real existing ledger. | DV05-01–04, DV06-01–05 |
| 4 | [MCP client compatibility](phases/DV04_MCP_COMPATIBILITY.md) | Dios Vivo endpoint/protocol/tool compatibility fixtures for the external Gateway/Gemini client. No Gemini implementation or Gateway changes. | DV02-05, relevant DV07-01/04 |
| 5 | [Acceptance and operations](phases/DV05_ACCEPTANCE_OPERATIONS.md) | Laravel regression, security, external contract parity evidence, user-run E2E and release readiness. | DV07-02–06, DV08-01–04 |

Applicable original DV task IDs are retained for traceability. Original DV03 link/code/session implementation tasks are intentionally excluded from Dios Vivo because Gateway owns them; the table above defines the new execution order. Each task has one authoritative checklist in its phase file. Do not recreate removed legacy plans or duplicate checklists.

## Normative documents

- [WhatsApp provider ownership](WHATSAPP_PROVIDER_OWNERSHIP.md): deprecated historical evidence and account-based contract; not an active execution plan.

- [CONTRACT.md](CONTRACT.md): Dios Vivo implementation contract and external Gateway boundary.
- [EXECUTION.md](EXECUTION.md): execution authorization, read-only Gateway preflight, test and safety rules.
- [GATEWAY_PLAN.md](GATEWAY_PLAN.md): handoff/reference for the separate Gateway repository only; not executable by Dios Vivo agents.
- [CONTRACT_SCHEMA_AND_VERIFICATION.md](references/CONTRACT_SCHEMA_AND_VERIFICATION.md): staged Dios Vivo schema changes and verification.
- [GATEWAY_AUTHENTICATION.md](references/GATEWAY_AUTHENTICATION.md): read-only evidence about the external Gateway implementation.
- [HISTORY.md](HISTORY.md) and [audits/](audits/): retained evidence. Do not repeat completed audits unless new evidence invalidates them.

## Cross-repository project provisioning

The [Gateway project integration plan](../gateway-project-integration/README.md) records the earlier project token, keyless REST and authentication work. The [delegated Sanctum PAT master plan](../gateway-delegated-authentication/README.md) defines the next refactoring and supersedes the former human callback and actor authentication contracts. DV01–DV05 checklists remain historical acceptance for the earlier delivery.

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
